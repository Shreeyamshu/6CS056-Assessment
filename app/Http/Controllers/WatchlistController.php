<?php

namespace App\Http\Controllers;

use App\Http\Catalogue;
use App\Models\Movie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WatchlistController extends Controller
{
    public function __construct(private Catalogue $catalogue) {}

    public function index(Request $request): View
    {
        $movies = $request->user()->watchlist()->orderByPivot('created_at', 'desc')->orderByDesc('movies.id')->get();

        return view('watchlist', compact('movies'));
    }

    public function returnToTitle(string $section, string $id): RedirectResponse
    {
        return to_route($section.'.show', $id);
    }

    public function store(Request $request, string $section, string $id): JsonResponse|RedirectResponse
    {
        $target = $this->catalogue->aliases()[$section.'/'.$id] ?? compact('section', 'id');
        $film = $this->catalogue->find($target['section'], $target['id']);
        if (! $film || blank($film['title'])) {
            $message = 'Could not load this title. Please try saving it again later.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 503)
                : back()->with('watchlist_status', $message);
        }

        DB::transaction(function () use ($request, $target, $film): void {
            $movie = Movie::rememberTitle($target['section'], $target['id'], $film);
            DB::table('watchlist_items')->upsert([
                'user_id' => $request->user()->id, 'movie_id' => $movie->id,
                'created_at' => now(), 'updated_at' => now(),
            ], ['user_id', 'movie_id'], ['updated_at']);
        });

        return $this->respond($request, true);
    }

    public function destroy(Request $request, string $section, string $id): JsonResponse|RedirectResponse
    {
        $target = $this->catalogue->aliases()[$section.'/'.$id] ?? compact('section', 'id');
        $watchlist = $request->user()->watchlist();
        $movie = $watchlist->where('section', $target['section'])->where('catalogue_id', $target['id'])->first();
        if ($movie) {
            $watchlist->detach($movie->id);
        }

        if (! $request->expectsJson() && $request->boolean('return_to_watchlist')) {
            return to_route('watchlist.index')->with('watchlist_status', 'Removed from your watchlist.');
        }

        return $this->respond($request, false);
    }

    private function respond(Request $request, bool $saved): JsonResponse|RedirectResponse
    {
        $message = $saved ? 'Saved to your watchlist.' : 'Removed from your watchlist.';

        return $request->expectsJson()
            ? response()->json(compact('saved', 'message'))
            : back()->with('watchlist_status', $message);
    }
}

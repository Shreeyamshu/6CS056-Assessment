<?php

namespace App\Http\Controllers;

use App\Http\Catalogue;
use App\Http\LiveCatalogue;
use App\Http\ProviderUnavailable;
use App\Models\Genre;
use App\Models\Mood;
use App\Models\Movie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DiscoveryController extends Controller
{
    public function __construct(private LiveCatalogue $liveCatalogue, private Catalogue $catalogue) {}

    public function index(?string $section = null): View
    {
        $sections = collect(config('cinema.sections'));
        $rows = $section
            ? collect([$section => $this->catalogue->handpicked($section)])
            : $sections->map(fn (string $label, string $key): Collection => $this->catalogue->handpicked($key)->take(6));

        if ($section) {
            $spotlight = $rows[$section]->take(4);
        } else {
            $spotlight = $this->catalogue->spotlight();
        }

        return view('discovery.index', [
            'section' => $section, 'sections' => $sections, 'rows' => $rows,
            'live' => $section === 'anime' || $this->liveCatalogue->hasTmdb(),
            'spotlight' => $spotlight, 'moods' => $section ? [] : Mood::where('active', true)->orderBy('id')->get(),
        ]);
    }

    public function browse(Request $request): View
    {
        $genres = Genre::where('visible', true)->orderBy('name')->pluck('name');
        $rules = Mood::where('active', true)->with('genres')->orderBy('id')->get()->keyBy('name');
        $moods = $rules->pluck('name');
        $sections = config('cinema.sections');
        $limits = [25, 30, 45, 60, 100, 120, 150, 180];

        $filters = validator($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', Rule::in(array_keys($sections))],
            'mood' => ['nullable', 'string', Rule::in($moods)],
            'genre' => ['nullable', 'string', Rule::in($genres)],
            'minutes' => ['nullable', 'integer', Rule::in($limits)],
        ]);
        abort_if($filters->fails(), 422, 'Please check your search filters.');

        $selected = $filters->validated();
        $rule = $rules->get($selected['mood'] ?? '');
        $matches = $this->catalogue->handpicked($selected['type'] ?? null)->filter(function (array $film) use ($selected, $rule): bool {
            $search = $selected['q'] ?? '';

            return ($search === '' || mb_stripos($film['title'].' '.($film['director'] ?? ''), $search) !== false)
                && (! $rule || $rule->matches($film))
                && (! isset($selected['genre']) || in_array($selected['genre'], $film['genres'], true))
                && (! isset($selected['minutes']) || $film['minutes'] <= $selected['minutes']);
        });

        $liveSections = [];
        if (mb_strlen($selected['q'] ?? '') >= 2 && ! isset($selected['genre']) && ! isset($selected['minutes']) && ! isset($selected['mood'])) {
            $liveSections = isset($selected['type']) ? [$selected['type']] : array_keys($sections);
        }

        if ($request->ajax()) {
            return view('components.movie-grid', ['films' => $matches, 'liveSections' => $liveSections, 'selected' => $selected]);
        }

        return view('discovery.browse', [
            'films' => $matches, 'moods' => $moods, 'genres' => $genres,
            'limits' => $limits, 'selected' => $selected, 'sections' => $sections, 'liveSections' => $liveSections,
        ]);
    }

    public function live(Request $request, string $section): View
    {
        $filters = validator($request->query(), [
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
            'page' => ['nullable', 'integer', 'between:1,500'],
        ]);
        abort_if($filters->fails(), 422);
        $query = $filters->validated();
        $page = (int) ($query['page'] ?? 1);
        $search = $query['q'] ?? '';
        $results = $this->liveCatalogue->listings($section, $search, $page);

        $aliases = $this->catalogue->aliases();

        return view('components.live-titles', compact('section', 'results', 'page', 'search', 'aliases'));
    }

    public function show(Request $request, string $id, string $section): View|RedirectResponse
    {
        $region = $request->query('region', $request->session()->get('region', 'GB'));
        abort_unless(is_string($region) && in_array($region, array_keys(config('cinema.regions')), true), 422);

        $alias = $this->catalogue->aliases()[$section.'/'.$id] ?? null;
        if ($alias) {
            return to_route($alias['section'].'.show', ['id' => $alias['id'], 'region' => $request->query('region')]);
        }

        $films = $this->catalogue->handpicked($section);
        try {
            $film = $this->catalogue->findForDisplay($section, $id);
        } catch (ProviderUnavailable) {
            $movie = $request->user()?->watchlist()
                ->where('section', $section)->where('catalogue_id', $id)->first();
            if ($movie) {
                return view('discovery.saved', compact('movie'));
            }
            $film = null;
        }
        if (! $film) {
            return redirect()->route($section)->with('catalogue_error', 'This title is temporarily unavailable. Please try again later.');
        }
        if ($request->has('region')) {
            $request->session()->put('region', $region);
        }

        $film = $this->liveCatalogue->withAvailability($film);
        $related = $films->except($id)->where('title', '!=', $film['title'])
            ->sortByDesc(fn (array $other): int => count(array_intersect($film['genres'], $other['genres']))
                + count(array_intersect($film['moods'] ?? [], $other['moods'])))
            ->take(6);

        $saved = $request->user()?->watchlist()->where('section', $section)->where('catalogue_id', $id)->exists() ?? false;

        $movie = Movie::where('section', $section)->where('catalogue_id', $id)
            ->withCount('publicReviews')->withAvg('publicReviews', 'rating')->first();
        $mine = $request->user() ? $movie?->reviews()->whereBelongsTo($request->user())->first() : null;
        $reviews = $movie?->publicReviews()->whereNotNull('body')->with('user:id,name')
            ->latest('id')->simplePaginate(5)->fragment('reviews');

        return view('discovery.show', compact('id', 'film', 'related', 'section', 'region', 'saved', 'movie', 'mine', 'reviews'));
    }

    public function surprise(Request $request): RedirectResponse
    {
        $section = $request->query('type') ?? 'movies';
        abort_unless(is_string($section), 404);
        $titles = $this->catalogue->handpicked($section);
        $id = $titles->keys()->random();

        return to_route($titles[$id]['section'].'.show', $id);
    }
}

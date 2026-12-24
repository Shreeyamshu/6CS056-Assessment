<?php

namespace App\Http\Controllers;

use App\Http\Catalogue;
use App\Models\Movie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SpotlightController extends Controller
{
    public function edit(Catalogue $catalogue): View
    {
        return view('spotlight', [
            'choices' => $catalogue->handpicked()->sortBy('title')->groupBy('section', preserveKeys: true),
            'selected' => $catalogue->spotlight()->keys(),
        ]);
    }

    public function update(Request $request, Catalogue $catalogue): RedirectResponse
    {
        $titles = $catalogue->handpicked();
        $data = $request->validate([
            'slots' => ['required', 'array', 'list', 'size:4'],
            'slots.*' => ['required', 'string', 'distinct', Rule::in($titles->keys())],
        ], [
            'slots.*.distinct' => 'Choose a different title for each position.',
            'slots.*.in' => 'Choose a title from the handpicked catalogue.',
        ]);

        DB::transaction(function () use ($data, $titles): void {
            DB::table('spotlight_slots')->delete();
            foreach ($data['slots'] as $position => $id) {
                $film = $titles[$id];
                $movie = Movie::rememberTitle($film['section'], $id, $film);
                DB::table('spotlight_slots')->insert(['position' => $position + 1, 'movie_id' => $movie->id]);
            }
        });

        return to_route('admin.spotlight.edit')->with('admin_status', 'The new spotlight is live on the homepage.');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DiscoveryController extends Controller
{
    public function index(): View
    {
        $films = config('cinema.films');

        return view('discovery.index', [
            'spotlight' => collect(config('cinema.spotlight'))->mapWithKeys(fn (string $id): array => [$id => $films[$id]]),
            'moods' => config('cinema.moods'),
            'picks' => array_slice($films, 0, 6, true),
        ]);
    }

    public function browse(Request $request): View
    {
        $films = collect(config('cinema.films'));
        $genres = $films->pluck('genres')->flatten()->unique()->sort()->values();
        $moods = config('cinema.moods');
        $limits = [100, 120, 150, 180];

        $filters = validator($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'mood' => ['nullable', 'string', Rule::in($moods)],
            'genre' => ['nullable', 'string', Rule::in($genres)],
            'minutes' => ['nullable', 'integer', Rule::in($limits)],
        ]);
        abort_if($filters->fails(), 422, 'Please check your movie filters.');

        $selected = $filters->validated();
        $matches = $films->filter(function (array $film) use ($selected): bool {
            $search = $selected['q'] ?? '';

            return ($search === '' || mb_stripos($film['title'].' '.$film['director'], $search) !== false)
                && (! isset($selected['mood']) || in_array($selected['mood'], $film['moods'], true))
                && (! isset($selected['genre']) || in_array($selected['genre'], $film['genres'], true))
                && (! isset($selected['minutes']) || $film['minutes'] <= $selected['minutes']);
        });

        if ($request->ajax()) {
            return view('components.movie-grid', ['films' => $matches]);
        }

        return view('discovery.browse', [
            'films' => $matches, 'moods' => $moods, 'genres' => $genres,
            'limits' => $limits, 'selected' => $selected,
        ]);
    }

    public function show(string $id): View
    {
        $films = config('cinema.films');
        abort_unless(isset($films[$id]), 404);
        $film = $films[$id];
        $related = collect($films)->except($id)
            ->sortByDesc(fn (array $other): int => count(array_intersect($film['genres'], $other['genres']))
                + count(array_intersect($film['moods'], $other['moods'])))
            ->take(6);

        return view('discovery.show', compact('id', 'film', 'related'));
    }

    public function surprise(): RedirectResponse
    {
        return to_route('movies.show', array_rand(config('cinema.films')));
    }
}

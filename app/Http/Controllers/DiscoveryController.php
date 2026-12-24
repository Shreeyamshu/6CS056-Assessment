<?php

namespace App\Http\Controllers;

use App\Http\LiveCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DiscoveryController extends Controller
{
    public function __construct(private LiveCatalogue $liveCatalogue) {}

    /**
     * @return Collection<string, array{section: string, title: string, minutes: int, year: int, genres: list<string>, moods: list<string>, trailer: string, summary: string, director?: string, anime?: bool, subject_left?: bool, tmdb_id?: int, anilist_id?: int}>
     */
    private function catalogue(?string $section = null): Collection
    {
        $movies = collect(config('cinema.films'))->map(fn (array $film): array => $film + ['section' => 'movies']);
        $series = collect(config('shows.tv-series'))->map(fn (array $show): array => $show + ['section' => 'tv-series']);
        $anime = collect(config('shows.anime'))->map(fn (array $show): array => $show + ['section' => 'anime']);

        return match ($section) {
            'movies' => $movies,
            'tv-series' => $series,
            'anime' => $anime->union($movies->where('anime', true)),
            null => $movies->union($series)->union($anime),
            default => abort(404),
        };
    }

    /**
     * @return array<string, array{id: string, section: string}>
     */
    private function aliases(): array
    {
        $aliases = [];
        foreach ($this->catalogue() as $id => $film) {
            $target = ['id' => $id, 'section' => $film['section']];
            $type = $film['section'] === 'movies' ? 'movies' : 'tv-series';
            $aliases[$type.'/cinemeta-'.$id] = $target;
            if (isset($film['tmdb_id'])) {
                $aliases[$type.'/tmdb-'.$film['tmdb_id']] = $target;
            }
            if (isset($film['anilist_id']) && $this->liveCatalogue->hasTmdb()) {
                $aliases['anime/anilist-'.$film['anilist_id']] = $target;
            }
        }

        return $aliases;
    }

    public function index(?string $section = null): View
    {
        $sections = collect(config('cinema.sections'));
        $rows = $section
            ? collect([$section => $this->catalogue($section)])
            : $sections->map(fn (string $label, string $key): Collection => $this->catalogue($key)->take(6));

        if ($section) {
            $spotlight = $rows[$section]->take(4);
        } else {
            $titles = $this->catalogue();
            $spotlight = collect(config('cinema.spotlight'))->mapWithKeys(fn (string $id): array => [$id => $titles[$id]]);
        }

        return view('discovery.index', [
            'section' => $section, 'sections' => $sections, 'rows' => $rows,
            'live' => $section === 'anime' || $this->liveCatalogue->hasTmdb(),
            'spotlight' => $spotlight, 'moods' => config('cinema.moods'),
        ]);
    }

    public function browse(Request $request): View
    {
        $genres = $this->catalogue()->pluck('genres')->flatten()->unique()->sort()->values();
        $moods = config('cinema.moods');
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
        $matches = $this->catalogue($selected['type'] ?? null)->filter(function (array $film) use ($selected): bool {
            $search = $selected['q'] ?? '';

            return ($search === '' || mb_stripos($film['title'].' '.($film['director'] ?? ''), $search) !== false)
                && (! isset($selected['mood']) || in_array($selected['mood'], $film['moods'], true))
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

        $aliases = $this->aliases();

        return view('components.live-titles', compact('section', 'results', 'page', 'search', 'aliases'));
    }

    public function show(Request $request, string $id, string $section): View|RedirectResponse
    {
        $region = $request->query('region', $request->session()->get('region', 'GB'));
        abort_unless(is_string($region) && in_array($region, array_keys(config('cinema.regions')), true), 422);

        $alias = $this->aliases()[$section.'/'.$id] ?? null;
        if ($alias) {
            return to_route($alias['section'].'.show', ['id' => $alias['id'], 'region' => $request->query('region')]);
        }

        $films = $this->catalogue($section);
        if (str_starts_with($id, 'tt')) {
            $film = $films->get($id);
            abort_unless($film && $film['section'] === $section, 404);
        } else {
            $film = $this->liveCatalogue->details($section, $id);
            if (! $film) {
                return redirect()->route($section)->with('catalogue_error', 'This title is temporarily unavailable. Please try again later.');
            }
        }
        if ($request->has('region')) {
            $request->session()->put('region', $region);
        }

        $film = $this->liveCatalogue->withAvailability($film);
        $related = $films->except($id)->where('title', '!=', $film['title'])
            ->sortByDesc(fn (array $other): int => count(array_intersect($film['genres'], $other['genres']))
                + count(array_intersect($film['moods'] ?? [], $other['moods'])))
            ->take(6);

        return view('discovery.show', compact('id', 'film', 'related', 'section', 'region'));
    }

    public function surprise(Request $request): RedirectResponse
    {
        $section = $request->query('type') ?? 'movies';
        abort_unless(is_string($section), 404);
        $titles = $this->catalogue($section);
        $id = $titles->keys()->random();

        return to_route($titles[$id]['section'].'.show', $id);
    }
}

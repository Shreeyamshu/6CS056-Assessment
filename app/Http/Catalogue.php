<?php

namespace App\Http;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Catalogue
{
    public function __construct(private LiveCatalogue $liveCatalogue) {}

    /** @return Collection<string, array<string, mixed>> */
    public function spotlight(): Collection
    {
        $titles = $this->handpicked();
        $slots = DB::table('spotlight_slots')->join('movies', 'movies.id', '=', 'spotlight_slots.movie_id')
            ->orderBy('position')->pluck('movies.catalogue_id');

        return $slots->concat(config('cinema.spotlight'))->unique()
            ->filter(fn (string $id): bool => $titles->has($id))->take(4)
            ->mapWithKeys(fn (string $id): array => [$id => $titles[$id]]);
    }

    /**
     * @return Collection<string, array{section: string, title: string, minutes: int, year: int, genres: list<string>, moods: list<string>, trailer: string, summary: string, director?: string, anime?: bool, subject_left?: bool, tmdb_id?: int, anilist_id?: int}>
     */
    public function handpicked(?string $section = null): Collection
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
    public function aliases(): array
    {
        $aliases = [];
        foreach ($this->handpicked() as $id => $film) {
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

    /** @return array<string, mixed>|null */
    public function find(string $section, string $id): ?array
    {
        try {
            return $this->findForDisplay($section, $id);
        } catch (ProviderUnavailable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     *
     * @throws ProviderUnavailable
     */
    public function findForDisplay(string $section, string $id): ?array
    {
        if (! str_starts_with($id, 'tt')) {
            return $this->liveCatalogue->details($section, $id);
        }

        $film = $this->handpicked($section)->get($id);
        abort_unless($film && $film['section'] === $section, 404);

        return $film;
    }
}

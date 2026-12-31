<?php

namespace App\Http;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LiveCatalogue
{
    private const ANIME_QUERY = <<<'GRAPHQL'
        query ($page: Int, $search: String, $sort: [MediaSort]) {
            Page(page: $page, perPage: 12) {
                pageInfo { hasNextPage }
                media(type: ANIME, isAdult: false, search: $search, sort: $sort) {
                    id title { english romaji } startDate { year } format genres coverImage { large }
                }
            }
        }
        GRAPHQL;

    private const ANIME_DETAILS = <<<'GRAPHQL'
        query ($id: Int) {
            Media(id: $id, type: ANIME, isAdult: false) {
                id title { english romaji } startDate { year } format genres coverImage { large }
                description(asHtml: false) bannerImage duration episodes trailer { site id }
            }
        }
        GRAPHQL;

    public function hasTmdb(): bool
    {
        return filled(config('services.tmdb.token'));
    }

    /**
     * @return array{titles: array<string,array>, more: bool, source: string}|null
     */
    public function listings(string $section, string $search, int $page): ?array
    {
        $type = $section === 'movies' ? 'movie' : 'tv';
        if ($section === 'anime') {
            $source = 'AniList';
            $response = $this->fetch($source, '', [
                'query' => self::ANIME_QUERY,
                'variables' => [
                    'page' => $page, 'search' => $search === '' ? null : $search,
                    'sort' => [$search === '' ? 'TRENDING_DESC' : 'SEARCH_MATCH'],
                ],
            ]);
            $items = $response['data']['Page']['media'] ?? null;
            $more = $response['data']['Page']['pageInfo']['hasNextPage'] ?? false;
        } elseif ($this->hasTmdb()) {
            $source = 'TMDB';
            $response = $search === ''
                ? $this->fetch($source, "trending/{$type}/week", ['page' => $page])
                : $this->fetch($source, "search/{$type}", ['query' => $search, 'include_adult' => 'false', 'page' => $page]);
            $items = $response['results'] ?? null;
            $more = is_int($response['total_pages'] ?? null) && $page < min(500, $response['total_pages']);
        } elseif ($search !== '' && $page === 1) {
            $source = 'Cinemeta';
            $kind = $type === 'movie' ? 'movie' : 'series';
            $response = $this->fetch($source, "catalog/{$kind}/top/search=".rawurlencode($search).'.json');
            $items = $response['metas'] ?? null;
            $more = false;
        } else {
            return null;
        }

        if (! is_array($items)) {
            return null;
        }

        $titles = [];
        foreach ($items as $item) {
            if (! is_array($item) || ! is_scalar($item['id'] ?? null) || ! empty($item['adult'])) {
                continue;
            }
            $id = (string) $item['id'];
            if (! $this->validId($source, $id)) {
                continue;
            }
            $title = $this->normalise($source, $section, $item);
            if ($title !== null) {
                $titles[strtolower($source).'-'.$id] = $title;
            }
        }

        return ['titles' => $titles, 'more' => $more && $page < 500, 'source' => $source];
    }

    private function validId(string $source, string $id): bool
    {
        return (bool) preg_match($source === 'Cinemeta' ? '/^tt[0-9]{7,10}$/' : '/^[1-9][0-9]{0,8}$/', $id);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function details(string $section, string $key): ?array
    {
        [$provider, $id] = array_pad(explode('-', $key, 2), 2, '');
        $source = match ($provider) {
            'anilist' => 'AniList',
            'tmdb' => 'TMDB',
            'cinemeta' => 'Cinemeta',
            default => null,
        };
        abort_unless($source && $this->validId($source, $id) && (($section === 'anime') === ($source === 'AniList')), 404);
        $movie = $section === 'movies';

        if ($source === 'AniList') {
            $response = $this->requestProvider($source, '', ['query' => self::ANIME_DETAILS, 'variables' => ['id' => (int) $id]]);
            $item = $response['data']['Media'] ?? null;
        } elseif ($source === 'Cinemeta') {
            $kind = $movie ? 'movie' : 'series';
            $response = $this->requestProvider($source, "meta/{$kind}/{$id}.json");
            $item = $response['meta'] ?? null;
            abort_if(isset($item['type']) && $item['type'] !== $kind, 404);
        } else {
            if (! $this->hasTmdb()) {
                return null;
            }
            $type = $movie ? 'movie' : 'tv';
            $item = $this->requestProvider($source, "{$type}/{$id}", ['append_to_response' => 'videos,credits,watch/providers']);
        }

        if (! is_array($item) || ! is_scalar($item['id'] ?? null) || (string) $item['id'] !== $id) {
            return null;
        }
        abort_if(! empty($item['adult']), 404);

        return $this->normalise($source, $section, $item);
    }

    /**
     * @param  array<string, mixed>  $film
     * @return array<string, mixed>
     */
    public function withAvailability(array $film): array
    {
        if (! $this->hasTmdb() || ($film['source'] ?? null) === 'TMDB') {
            return $film;
        }

        $movie = $film['movie'] ?? ($film['section'] === 'movies');
        $type = $movie ? 'movie' : 'tv';
        if (isset($film['anilist_id'])) {
            $anime = $this->fetch('AniList', '', [
                'query' => self::ANIME_DETAILS, 'variables' => ['id' => $film['anilist_id']],
            ], optional: true);
            $film['episodes'] = $this->positiveNumber($anime['data']['Media']['episodes'] ?? null);
            $film['movie'] = $movie;
        }

        $id = $film['tmdb_id'] ?? null;
        if (! $id && $film['section'] === 'anime' && ! empty($film['year'])) {
            $response = $this->fetch('TMDB', 'search/'.$type, [
                'query' => $film['title'], 'include_adult' => 'false',
                $movie ? 'year' : 'first_air_date_year' => $film['year'],
            ], optional: true);
            $matches = collect($response['results'] ?? [])->filter(function (mixed $item) use ($film): bool {
                if (! is_array($item) || ! is_array($item['genre_ids'] ?? null)) {
                    return false;
                }

                $title = $item['title'] ?? $item['name'] ?? '';
                $date = $item['release_date'] ?? $item['first_air_date'] ?? '';

                return empty($item['adult']) && is_string($title) && is_string($date)
                    && in_array(16, $item['genre_ids'], true)
                    && mb_strtolower($title) === mb_strtolower($film['title'])
                    && substr($date, 0, 4) === (string) $film['year'];
            });
            if ($matches->count() === 1) {
                $id = $matches->first()['id'] ?? null;
            }
        }

        if (is_int($id) && $id > 0) {
            $details = $this->fetch('TMDB', $type.'/'.$id, ['append_to_response' => 'videos,credits,watch/providers'], optional: true);
            if (($details['id'] ?? null) === $id && empty($details['adult'])) {
                $film['providers'] = $this->providers($details);
                if ($film['section'] === 'tv-series') {
                    $film['episodes'] = $this->positiveNumber($details['number_of_episodes'] ?? null);
                    $film['movie'] = false;
                }
            }
        }

        return $film;
    }

    /**
     * @param  array<string,mixed>  $parameters
     * @return array<string,mixed>|null
     */
    private function fetch(string $source, string $path, array $parameters = [], bool $optional = false): ?array
    {
        try {
            return $this->requestProvider($source, $path, $parameters, $optional);
        } catch (ProviderUnavailable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>|null
     *
     * @throws ProviderUnavailable
     */
    private function requestProvider(string $source, string $path, array $parameters = [], bool $optional = false): ?array
    {
        $key = 'live:'.$source.':'.hash('sha256', $path.json_encode($parameters));
        $cooldown = 'live:cooldown:'.$source;

        return Cache::remember($key, 600, function () use ($source, $path, $parameters, $cooldown, $optional): ?array {
            if (Cache::has($cooldown)) {
                throw new ProviderUnavailable;
            }
            $http = Http::acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(7);
            try {
                $response = match ($source) {
                    'AniList' => $http->post('https://graphql.anilist.co', $parameters),
                    'TMDB' => $http->withToken(config('services.tmdb.token'))->get('https://api.themoviedb.org/3/'.$path, $parameters),
                    'Cinemeta' => $http->get('https://v3-cinemeta.strem.io/'.$path),
                };
            } catch (ConnectionException $error) {
                throw new ProviderUnavailable(previous: $error);
            }

            if ($response->status() === 429) {
                Cache::put($cooldown, true, min(3600, max(60, (int) $response->header('Retry-After'))));
            }
            if ($response->serverError() || in_array($response->status(), [408, 429], true)) {
                throw new ProviderUnavailable;
            }
            if (! $optional && $response->status() === 404 && ! str_starts_with($path, 'catalog/')) {
                abort(404);
            }
            $data = $response->json();
            if (! $response->successful() || ! is_array($data) || isset($data['errors'])) {
                return null;
            }
            unset($data['meta']['videos'], $data['credits']['cast']);

            return $data;
        });
    }

    private function positiveNumber(mixed $value): ?int
    {
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, array<string, mixed>>
     */
    private function providers(array $item): array
    {
        $regions = [];
        foreach (config('cinema.regions') as $code => $name) {
            $availability = $item['watch/providers']['results'][$code] ?? null;
            if (! is_array($availability)) {
                continue;
            }
            if (is_string($availability['link'] ?? null) && str_starts_with($availability['link'], 'https://www.themoviedb.org/')) {
                $regions[$code]['link'] = $availability['link'];
            }
            foreach (['flatrate', 'free', 'ads', 'rent', 'buy'] as $group) {
                if (! is_array($availability[$group] ?? null)) {
                    continue;
                }
                foreach ($availability[$group] as $provider) {
                    $providerName = $provider['provider_name'] ?? null;
                    if (is_string($providerName) && filled($providerName)) {
                        $regions[$code][$group][] = [
                            'provider_name' => $providerName,
                            'logo_path' => is_string($provider['logo_path'] ?? null) ? $provider['logo_path'] : null,
                        ];
                    }
                }
            }
        }

        return $regions;
    }

    /**
     * @param  array<string,mixed>  $item
     * @return array{section:string, title:string, year:string, genres:list<string>, poster:?string, backdrop:?string, minutes:?int, summary:string, trailer:?string, director:?string, movie:bool, episodes:?int, providers:array, source:string}|null
     */
    private function normalise(string $source, string $section, array $item): ?array
    {
        $movie = $section === 'movies';
        $director = null;
        $providers = [];
        $episodes = null;

        if ($source === 'AniList') {
            $title = $item['title']['english'] ?? $item['title']['romaji'] ?? '';
            $date = $item['startDate']['year'] ?? '';
            $movie = ($item['format'] ?? '') === 'MOVIE';
            $genres = $item['genres'] ?? [];
            $poster = $item['coverImage']['large'] ?? null;
            $backdrop = $item['bannerImage'] ?? null;
            $minutes = $item['duration'] ?? null;
            $episodes = $item['episodes'] ?? null;
            $trailer = ($item['trailer']['site'] ?? '') === 'youtube' ? ($item['trailer']['id'] ?? null) : null;
        } elseif ($source === 'Cinemeta') {
            $title = $item['name'] ?? '';
            $date = $item['releaseInfo'] ?? $item['year'] ?? '';
            $genres = $item['genres'] ?? [];
            $poster = $item['poster'] ?? null;
            $backdrop = $item['background'] ?? null;
            $minutes = (int) ($item['runtime'] ?? 0);
            $trailer = $item['trailers'][0]['source'] ?? null;
            $director = $movie ? ($item['director'][0] ?? null) : null;
        } else {
            $title = $item['title'] ?? $item['name'] ?? '';
            $date = $item['release_date'] ?? $item['first_air_date'] ?? '';
            $genres = is_array($item['genres'] ?? null) ? array_column($item['genres'], 'name') : [];
            $poster = ! is_string($item['poster_path'] ?? null) || blank($item['poster_path']) ? null : 'https://image.tmdb.org/t/p/w500'.$item['poster_path'];
            $backdrop = ! is_string($item['backdrop_path'] ?? null) || blank($item['backdrop_path']) ? null : 'https://image.tmdb.org/t/p/w1280'.$item['backdrop_path'];
            $minutes = $movie ? ($item['runtime'] ?? null) : ($item['episode_run_time'][0] ?? $item['last_episode_to_air']['runtime'] ?? null);
            $episodes = $item['number_of_episodes'] ?? null;
            $trailer = collect($item['videos']['results'] ?? [])
                ->where('site', 'YouTube')->where('type', 'Trailer')->sortByDesc('official')->first()['key'] ?? null;
            $director = collect($item['credits']['crew'] ?? [])->firstWhere('job', 'Director')['name'] ?? null;
            $providers = $this->providers($item);
        }

        if (! is_string($title) || blank($title)) {
            return null;
        }

        $summary = $item['description'] ?? $item['overview'] ?? '';
        $genres = is_array($genres) ? array_values(array_filter($genres, 'is_string')) : [];

        return [
            'section' => $section, 'source' => $source, 'movie' => $movie,
            'title' => $title, 'year' => is_scalar($date) ? substr((string) $date, 0, 4) : '', 'genres' => $genres,
            'poster' => is_string($poster) && str_starts_with($poster, 'https://') ? $poster : null,
            'backdrop' => is_string($backdrop) && str_starts_with($backdrop, 'https://') ? $backdrop : null,
            'minutes' => $this->positiveNumber($minutes), 'episodes' => $this->positiveNumber($episodes),
            'director' => is_string($director) ? $director : null,
            'summary' => is_string($summary) ? trim(html_entity_decode(strip_tags($summary))) : '',
            'trailer' => is_string($trailer) && preg_match('/^[a-zA-Z0-9_-]{11}$/', $trailer) ? $trailer : null,
            'providers' => $providers,
        ];
    }
}

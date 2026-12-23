<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LiveCatalogueTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        config(['services.tmdb.token' => 'test-token']);
    }

    public function test_search_requests_live_results_only_for_unfiltered_title_searches(): void
    {
        $this->get(route('discover', ['q' => 'Matrix', 'type' => 'movies']))
            ->assertOk()->assertSee(route('catalogue', ['section' => 'movies', 'q' => 'Matrix']))
            ->assertDontSee('/catalogue/anime');
        $this->get(route('discover', ['q' => 'Matrix', 'minutes' => 120]))
            ->assertOk()->assertDontSee('data-live');
        Http::assertNothingSent();
    }

    public function test_tmdb_search_is_cached_and_the_token_stays_on_the_server(): void
    {
        Http::fake(['api.themoviedb.org/3/search/movie*' => Http::response([
            'results' => [
                ['id' => 603, 'title' => 'The Matrix', 'release_date' => '1999-01-01', 'poster_path' => '/test.jpg'],
                ['id' => 123, 'title' => 'Hidden title', 'adult' => true],
            ],
            'total_pages' => 3,
        ])]);
        $url = route('catalogue', ['section' => 'movies', 'q' => 'Matrix', 'page' => 2]);
        $this->get($url)->assertOk()->assertSee('The Matrix')->assertSee('1999')
            ->assertSee('https://image.tmdb.org/t/p/w500/test.jpg')->assertSee(route('movies.show', 'tmdb-603'))
            ->assertDontSee('Hidden title')->assertSee('Page 2')->assertDontSee('test-token');
        $this->get($url)->assertOk()->assertSee('The Matrix');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['query'] === 'Matrix' && (int) $request['page'] === 2);
    }

    public function test_trending_tv_has_its_own_route_and_handles_missing_artwork(): void
    {
        Http::fake(['api.themoviedb.org/3/trending/tv/week*' => Http::response([
            'results' => [['id' => 10, 'name' => 'Sample TV', 'first_air_date' => '2025-02-03']],
        ])]);
        $this->get(route('catalogue', 'tv-series'))->assertOk()->assertSee('Sample TV')
            ->assertSee(route('tv-series.show', 'tmdb-10'))->assertSee('Poster unavailable');
    }

    public function test_movie_details_prefer_official_trailers_and_show_only_local_providers(): void
    {
        Http::fake(['api.themoviedb.org/3/movie/603*' => Http::response([
            'id' => 603, 'title' => 'The Matrix', 'runtime' => 136, 'genres' => [['name' => 'Action']],
            'videos' => ['results' => [
                ['type' => 'Trailer', 'site' => 'YouTube', 'key' => '12345678901', 'official' => false],
                ['type' => 'Trailer', 'site' => 'YouTube', 'key' => 'ABCDEFGHIJK', 'official' => true],
            ]],
            'watch/providers' => ['results' => [
                'GB' => ['rent' => [['provider_name' => 'UK rental']]],
                'NP' => ['flatrate' => [['provider_name' => 'Nepal stream']]],
            ]],
        ])]);
        $this->get(route('movies.show', ['id' => 'tmdb-603', 'region' => 'NP']))
            ->assertOk()->assertSee('2h 16m')->assertSee('ABCDEFGHIJK')->assertDontSee('12345678901')
            ->assertSee('Nepal stream')->assertDontSee('UK rental')->assertSee('JustWatch')->assertDontSee('test-token');
    }

    public function test_anime_search_and_details_work_without_a_token(): void
    {
        config(['services.tmdb.token' => null]);
        $anime = ['id' => 269, 'title' => ['romaji' => 'Bleach'], 'format' => 'TV', 'episodes' => 366, 'duration' => 24];
        Http::fake(['graphql.anilist.co' => Http::sequence()
            ->push(['data' => ['Page' => ['media' => [$anime], 'pageInfo' => ['hasNextPage' => true]]]])
            ->push(['data' => ['Media' => $anime + ['description' => '<b>Ichigo</b>', 'trailer' => ['site' => 'other', 'id' => '12345678901']]]])]);
        $this->get(route('catalogue', ['section' => 'anime', 'q' => 'Bleach']))->assertOk()
            ->assertSee(route('anime.show', 'anilist-269'))->assertSee('Next');
        $this->get(route('anime.show', 'anilist-269'))->assertOk()
            ->assertSee('366 episodes')->assertSee('~24 min / ep')->assertSee('Trailer unavailable')
            ->assertSee('Ichigo')->assertDontSee('<b>Ichigo</b>', false);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && ! $request->hasHeader('Authorization') && ($request['variables']['search'] ?? null) === 'Bleach');
    }

    public function test_cinemeta_supports_tv_search_and_details_before_setup(): void
    {
        config(['services.tmdb.token' => null]);
        $show = ['id' => 'tt11280740', 'name' => 'Severance', 'type' => 'series', 'runtime' => '49 min'];
        Http::fake([
            'v3-cinemeta.strem.io/catalog/series/top/search=Severance.json' => Http::response(['metas' => [$show]]),
            'v3-cinemeta.strem.io/meta/series/tt11280740.json' => Http::response(['meta' => $show]),
        ]);
        $url = route('tv-series.show', 'cinemeta-tt11280740');
        $this->get(route('catalogue', ['section' => 'tv-series', 'q' => 'Severance']))->assertOk()->assertSee($url);
        $this->get($url)->assertOk()->assertSee('Severance')->assertSee('~49 min / ep');
    }

    public function test_rate_limited_provider_backs_off_and_curated_results_stay_available(): void
    {
        Http::fake(['graphql.anilist.co' => Http::response([], 429, ['Retry-After' => '60'])]);
        $this->get(route('catalogue', 'anime'))->assertOk()->assertSee('Try again');
        $this->get(route('catalogue', ['section' => 'anime', 'page' => 2]))->assertOk()->assertSee('Try again');
        Http::assertSentCount(1);
        $this->get(route('anime'))->assertOk()->assertSee('Jujutsu Kaisen');
    }

    public function test_failed_connection_returns_to_the_section_and_empty_search_is_distinct(): void
    {
        Http::fake([
            'api.themoviedb.org/3/tv/*' => Http::failedConnection(),
            'api.themoviedb.org/3/search/tv*' => Http::response(['results' => []]),
        ]);
        $this->get(route('tv-series.show', 'tmdb-123'))->assertRedirect(route('tv-series'))->assertSessionHas('catalogue_error');
        $this->get(route('catalogue', ['section' => 'tv-series', 'q' => 'nothing']))->assertOk()->assertSee('No matching titles');
    }

    public function test_invalid_queries_and_provider_ids_are_rejected_before_any_api_calls(): void
    {
        $this->get(route('catalogue', ['section' => 'movies', 'page' => 501]))->assertUnprocessable();
        $this->get(route('catalogue', ['section' => 'anime', 'q' => ['xx']]))->assertUnprocessable();
        $this->get(route('anime.show', 'tmdb-123'))->assertNotFound();
        $this->get(route('movies.show', 'tmdb-bad'))->assertNotFound();
        $this->get(route('movies.show', ['id' => 'tmdb-603', 'region' => 'XX']))->assertUnprocessable();
        Http::assertNothingSent();
    }
}

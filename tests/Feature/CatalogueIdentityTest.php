<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogueIdentityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        config(['services.tmdb.token' => 'test-token']);
    }

    public function test_live_results_share_a_link_with_the_handpicked_series_without_combining_remakes(): void
    {
        Http::fake(['api.themoviedb.org/3/search/tv*' => Http::response(['results' => [
            ['id' => 1399, 'name' => 'Game of Thrones', 'first_air_date' => '2011-04-17'],
            ['id' => 88888, 'name' => 'Game of Thrones', 'first_air_date' => '2026-04-17'],
        ]])]);
        $url = route('tv-series.show', 'tt0944947');
        $this->get(route('catalogue', ['section' => 'tv-series', 'q' => 'Game of Thrones']))
            ->assertOk()->assertSee($url)->assertDontSee('/tv-series/tmdb-1399')->assertSee('/tv-series/tmdb-88888');
        $this->get(route('tv-series.show', ['id' => 'tmdb-1399', 'region' => 'NP']))
            ->assertRedirect(route('tv-series.show', ['id' => 'tt0944947', 'region' => 'NP']));
        $this->get(route('tv-series.show', 'cinemeta-tt0944947'))->assertRedirect($url);
    }

    public function test_handpicked_details_show_local_providers_and_remember_the_country_on_other_pages(): void
    {
        $providers = ['results' => [
            'NP' => ['flatrate' => [['provider_name' => 'Nepal stream', 'logo_path' => '/logo.jpg']]],
            'GB' => ['rent' => [['provider_name' => 'British rental']]],
        ]];
        Http::fake([
            'api.themoviedb.org/3/tv/1399*' => Http::response(['id' => 1399, 'watch/providers' => $providers]),
            'api.themoviedb.org/3/movie/414906*' => Http::response(['id' => 414906, 'watch/providers' => $providers]),
        ]);
        $this->get(route('tv-series.show', ['id' => 'tt0944947', 'region' => 'NP']))
            ->assertOk()->assertSee('Where to watch')->assertSee('Nepal stream')->assertSee('/w92/logo.jpg')
            ->assertSee('~57 min / ep')->assertDontSee('British rental');
        $this->get(route('movies.show', 'tt1877830'))->assertOk()->assertSee('Nepal stream')->assertDontSee('British rental');
    }

    public function test_anime_and_tv_aliases_resolve_to_the_same_show_and_preserve_the_sequel(): void
    {
        $url = route('anime.show', 'tt0434665');
        $this->get(route('anime.show', 'anilist-269'))->assertRedirect($url);
        $this->get(route('tv-series.show', 'tmdb-30984'))->assertRedirect($url);
        $this->get(route('anime.show', 'anilist-116674'))->assertRedirect(route('anime.show', 'tt14986406'));
        $this->get(route('anime.show', 'anilist-199'))->assertRedirect(route('movies.show', 'tt0245429'));
        Http::assertNothingSent();
    }

    public function test_anime_keeps_its_own_episode_count_when_tmdb_groups_separate_releases(): void
    {
        Http::fake([
            'graphql.anilist.co' => Http::response(['data' => ['Media' => ['id' => 269, 'episodes' => 366]]]),
            'api.themoviedb.org/3/tv/30984*' => Http::response(['id' => 30984, 'number_of_episodes' => 416]),
        ]);

        $this->get(route('anime.show', 'tt0434665'))->assertOk()
            ->assertSee('366 episodes')->assertDontSee('416 episodes');
    }

    public function test_failed_lookup_keeps_the_handpicked_page_usable(): void
    {
        Http::fake(['api.themoviedb.org/3/tv/1399*' => Http::response([], 404)]);
        $this->get(route('tv-series.show', 'tt0944947'))->assertOk()->assertSee('Game of Thrones')
            ->assertSee('Availability is unknown')->assertSee('Watch trailer');
    }

    public function test_anime_outside_the_picks_uses_an_unambiguous_animated_match(): void
    {
        Http::fake([
            'graphql.anilist.co' => Http::response(['data' => ['Media' => [
                'id' => 9876, 'title' => ['english' => 'Example'], 'startDate' => ['year' => 2020], 'format' => 'TV',
            ]]]),
            'api.themoviedb.org/3/search/tv*' => Http::response(['results' => [
                ['id' => 200, 'name' => 'Example', 'first_air_date' => '2020-06-01', 'genre_ids' => [18]],
                ['id' => 201, 'name' => 'Example', 'first_air_date' => '2020-04-01', 'genre_ids' => [16]],
            ]]),
            'api.themoviedb.org/3/tv/201*' => Http::response([
                'id' => 201, 'watch/providers' => ['results' => ['GB' => ['free' => [['provider_name' => 'Anime service']]]]],
            ]),
        ]);
        $this->get(route('anime.show', 'anilist-9876'))->assertOk()->assertSee('Anime service');
    }

    public function test_tv_uses_the_last_episode_runtime_if_the_typical_duration_is_missing(): void
    {
        Http::fake(['api.themoviedb.org/3/tv/123*' => Http::response([
            'id' => 123, 'name' => 'Example', 'episode_run_time' => [], 'last_episode_to_air' => ['runtime' => 54],
        ])]);
        $this->get(route('tv-series.show', 'tmdb-123'))->assertOk()->assertSee('~54 min / ep');
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogueFallbackTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        config(['services.tmdb.token' => 'test-token']);
    }

    public function test_bad_entries_do_not_hide_valid_search_results(): void
    {
        Http::fake(['api.themoviedb.org/3/search/movie*' => Http::response(['results' => [
            ['id' => ['broken'], 'title' => 'Invalid ID'],
            ['id' => 701, 'title' => ['broken']],
            ['id' => 702, 'title' => 'Good result', 'poster_path' => [], 'release_date' => []],
        ]])]);

        $this->get(route('catalogue', ['section' => 'movies', 'q' => 'Good']))
            ->assertOk()->assertSee('Good result')->assertSee('Poster unavailable')
            ->assertDontSee('Invalid ID')->assertDontSee('tmdb-701');
    }

    public function test_damaged_optional_details_leave_the_title_and_valid_providers_available(): void
    {
        Http::fake(['api.themoviedb.org/3/movie/701*' => Http::response([
            'id' => 701, 'title' => 'Good result', 'genres' => 'missing', 'runtime' => 'unknown',
            'overview' => [], 'videos' => ['results' => [['type' => 'Trailer', 'site' => 'YouTube', 'key' => []]]],
            'watch/providers' => ['results' => ['GB' => [
                'link' => [], 'rent' => 'missing', 'buy' => [null, [], ['provider_name' => 'Cinema Store']],
            ]]],
        ])]);

        $this->get(route('movies.show', 'tmdb-701'))->assertOk()->assertSee('Good result')
            ->assertSee('Runtime unknown')->assertSee('Trailer unavailable')->assertSee('Cinema Store')
            ->assertDontSee('View on TMDB');
    }

    public function test_invalid_local_availability_does_not_break_a_handpicked_title(): void
    {
        Http::fake(['api.themoviedb.org/3/tv/1399*' => Http::response([
            'id' => 1399, 'watch/providers' => ['results' => ['GB' => 'missing']],
        ])]);

        $this->get(route('tv-series.show', 'tt0944947'))->assertOk()->assertSee('Game of Thrones')
            ->assertSee('Availability is unknown for this country.');
    }

    public function test_details_without_a_usable_title_offer_a_way_back_to_the_catalogue(): void
    {
        Http::fake(['api.themoviedb.org/3/movie/701*' => Http::response(['id' => 701, 'title' => ' '])]);

        $this->get(route('movies.show', 'tmdb-701'))->assertRedirectToRoute('movies')
            ->assertSessionHas('catalogue_error');
    }
}

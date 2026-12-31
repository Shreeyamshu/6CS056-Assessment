<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SavedTitleFallbackTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        config(['services.tmdb.token' => 'test-token']);
    }

    public function test_only_the_owner_can_read_and_remove_a_saved_title_during_a_timeout(): void
    {
        $owner = User::factory()->create();
        $movie = Movie::factory()->create(['section' => 'movies', 'catalogue_id' => 'tmdb-777', 'title' => 'Saved <film>', 'year' => '2021']);
        $owner->watchlist()->attach($movie);
        Http::fake(['api.themoviedb.org/3/movie/777*' => Http::failedConnection()]);
        $page = route('movies.show', 'tmdb-777');

        $this->get($page)->assertRedirectToRoute('movies');
        $this->actingAs(User::factory()->create())->get($page)->assertRedirectToRoute('movies');
        $this->actingAs($owner)->get($page)->assertOk()->assertSee('Saved <film>')->assertSee('2021')
            ->assertSee('Live details are temporarily unavailable')->assertSee('Remove from watchlist')->assertSee('Try again');
        $this->delete(route('watchlist.destroy', ['movies', 'tmdb-777']), ['return_to_watchlist' => '1'])->assertRedirectToRoute('watchlist.index');
        $this->assertDatabaseCount('watchlist_items', 0);
        $this->get($page)->assertRedirectToRoute('movies');
    }

    public function test_a_rate_limit_uses_saved_details_but_a_mismatched_response_does_not(): void
    {
        $owner = User::factory()->create();
        $owner->watchlist()->attach(Movie::factory()->create(['section' => 'movies', 'catalogue_id' => 'tmdb-777', 'title' => 'Stored film']));
        $owner->watchlist()->attach(Movie::factory()->create(['section' => 'movies', 'catalogue_id' => 'tmdb-778']));
        Http::fake([
            'api.themoviedb.org/3/movie/778*' => Http::response(['id' => 999, 'title' => 'Other film']),
            'api.themoviedb.org/3/movie/777*' => Http::response([], 429),
        ]);
        $page = route('movies.show', 'tmdb-777');

        $this->actingAs($owner)->get(route('movies.show', 'tmdb-778'))->assertRedirectToRoute('movies');
        $this->get($page)->assertOk()->assertSee('Stored film');
        $this->get($page)->assertOk()->assertSee('Stored film');
        Http::assertSentCount(2);
    }

    public function test_film_and_series_with_equal_provider_ids_recover_independently(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Http::fake([
            'api.themoviedb.org/3/movie/777*' => Http::sequence()->pushStatus(503)->push(['id' => 777, 'title' => 'Live film']),
            'api.themoviedb.org/3/tv/777*' => Http::sequence()->pushStatus(504)->push(['id' => 777, 'name' => 'Live show']),
        ]);
        foreach (['movies' => 'film', 'tv-series' => 'show'] as $section => $label) {
            $user->watchlist()->attach(Movie::factory()->create([
                'section' => $section, 'catalogue_id' => 'tmdb-777', 'title' => 'Saved '.$label,
            ]));
        }

        foreach (['movies' => 'film', 'tv-series' => 'show'] as $section => $label) {
            $url = route($section.'.show', 'tmdb-777');
            $this->get($url)->assertOk()->assertSee('Saved '.$label)->assertSee('Live details are temporarily unavailable');
            $this->get($url)->assertOk()->assertSee('Live '.$label)->assertDontSee('Live details are temporarily unavailable');
        }
    }

    public static function rejectedDetails(): array
    {
        return [
            'missing' => [404, []],
            'restricted' => [200, ['id' => 777, 'title' => 'Restricted', 'adult' => true]],
        ];
    }

    /** @param array<string, mixed> $response */
    #[DataProvider('rejectedDetails')]
    public function test_a_missing_or_restricted_title_never_uses_the_saved_copy(int $status, array $response): void
    {
        $owner = User::factory()->create();
        $owner->watchlist()->attach(Movie::factory()->create(['section' => 'movies', 'catalogue_id' => 'tmdb-777', 'title' => 'Private copy']));
        Http::fake(['api.themoviedb.org/3/movie/777*' => Http::response($response, $status)]);

        $this->actingAs($owner)->get(route('movies.show', 'tmdb-777'))->assertNotFound()->assertDontSee('Private copy');
    }
}

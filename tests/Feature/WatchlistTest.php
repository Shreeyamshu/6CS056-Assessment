<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WatchlistTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_guests_must_sign_in_and_can_return_to_the_title_after_login(): void
    {
        $member = User::factory()->create();
        $title = ['tv-series', 'tt0944947'];
        $this->get(route('watchlist.index'))->assertRedirectToRoute('login');
        $this->putJson(route('watchlist.store', $title))->assertUnauthorized();
        $this->deleteJson(route('watchlist.destroy', $title))->assertUnauthorized();
        $this->get(route('watchlist.return', $title))->assertRedirectToRoute('login');
        $this->post(route('login.store'), ['email' => $member->email, 'password' => 'password'])
            ->assertRedirectToRoute('watchlist.return', $title);
        $this->get(route('watchlist.return', $title))->assertRedirectToRoute('tv-series.show', 'tt0944947');
        $this->assertDatabaseCount('watchlist_items', 0);
    }

    public function test_saving_via_multiple_catalogue_links_creates_one_record_and_toggles_the_button(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('tv-series.show', 'tt0944947'))->assertSee('aria-pressed="false"', false);
        foreach (['tt0944947', 'tmdb-1399', 'cinemeta-tt0944947'] as $id) {
            $this->putJson(route('watchlist.store', ['tv-series', $id]), ['title' => 'Forged title'])
                ->assertOk()->assertJsonPath('saved', true);
        }
        $this->assertDatabaseCount('movies', 1);
        $this->assertDatabaseCount('watchlist_items', 1);
        $this->get(route('watchlist.index'))->assertOk()->assertSee('Game of Thrones')->assertDontSee('Forged title');
        $this->get(route('tv-series.show', 'tt0944947'))->assertSee('aria-pressed="true"', false);
        $this->deleteJson(route('watchlist.destroy', ['tv-series', 'tmdb-1399']))->assertOk()->assertJsonPath('saved', false);
        $this->get(route('watchlist.index'))->assertOk()->assertSee('Your watchlist is empty')->assertDontSee('Game of Thrones');
        $this->assertDatabaseCount('watchlist_items', 0);
        $this->assertDatabaseCount('movies', 1);
    }

    public function test_two_members_have_private_lists_and_can_share_a_title_without_sharing_membership(): void
    {
        [$owner, $other] = User::factory()->count(2)->create();
        $title = ['movies', 'tt1877830'];
        $this->actingAs($owner)->putJson(route('watchlist.store', $title))->assertOk();
        $this->actingAs($other)->get(route('watchlist.index', ['user_id' => $owner->id]))->assertDontSee('The Batman');
        $this->deleteJson(route('watchlist.destroy', $title), ['user_id' => $owner->id])->assertOk();
        $this->putJson(route('watchlist.store', $title))->assertOk();
        $this->assertSame(2, Movie::sole()->savedBy()->count());
        $this->deleteJson(route('watchlist.destroy', $title))->assertOk();
        $this->actingAs($owner)->get(route('watchlist.index'))->assertSee('The Batman');
        $this->assertDatabaseCount('watchlist_items', 1);
    }

    public function test_live_movie_and_series_with_the_same_provider_number_remain_distinct_and_can_be_removed_offline(): void
    {
        config(['services.tmdb.token' => 'test-token']);
        Http::fake([
            'api.themoviedb.org/3/movie/777*' => Http::response(['id' => 777, 'title' => 'Movie A', 'poster_path' => '/test.jpg']),
            'api.themoviedb.org/3/tv/777*' => Http::response(['id' => 777, 'name' => 'Show B']),
        ]);

        $this->actingAs(User::factory()->create());
        foreach (['movies', 'tv-series'] as $section) {
            $this->putJson(route('watchlist.store', [$section, 'tmdb-777']))->assertOk();
        }
        $this->get(route('watchlist.index'))->assertOk()->assertSee('Movie A')->assertSee('Show B')
            ->assertSee('/w500/test.jpg')->assertSee('Poster unavailable');
        $this->deleteJson(route('watchlist.destroy', ['movies', 'tmdb-777']))->assertOk();
        Http::assertSentCount(2);
        $this->assertDatabaseCount('movies', 2);
        $this->assertDatabaseCount('watchlist_items', 1);
    }

    public function test_anime_is_saved_using_a_normal_form_and_deleting_the_account_clears_membership(): void
    {
        $user = User::factory()->create();
        $url = route('anime.show', 'tt0434665');
        $this->actingAs($user)->from($url)->post(route('watchlist.store', ['anime', 'tt0434665']), ['_method' => 'PUT'])
            ->assertRedirect($url)->assertSessionHas('watchlist_status');
        $this->get(route('watchlist.index'))->assertSee('Bleach')->assertSee($url);
        $user->delete();
        $this->assertDatabaseCount('watchlist_items', 0);
    }

    public function test_invalid_or_unavailable_titles_leave_the_list_unchanged(): void
    {
        $this->actingAs(User::factory()->create());
        $this->putJson(route('watchlist.store', ['movies', 'tt0944947']))->assertNotFound();
        $this->putJson(route('watchlist.store', ['movies', 'invalid']))->assertNotFound();
        $this->putJson(route('watchlist.store', ['movies', 'tmdb-777']))->assertStatus(503);
        $this->assertDatabaseCount('movies', 0);
        $this->assertDatabaseCount('watchlist_items', 0);
    }
}

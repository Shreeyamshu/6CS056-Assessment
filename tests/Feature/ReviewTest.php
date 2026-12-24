<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_guests_cannot_post_a_review(): void
    {
        $this->post(route('reviews.store', ['movies', 'tt1877830']), ['rating' => 9])->assertRedirectToRoute('login');
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_only_the_authenticated_member_and_server_title_are_used(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->post(route('reviews.store', ['tv-series', 'tmdb-1399']), [
            'user_id' => 999, 'movie_id' => 999, 'hidden_at' => now(), 'rating' => '10', 'body' => 'Loved the world building.',
        ])->assertRedirect(route('tv-series.show', 'tt0944947').'#reviews')->assertSessionHas('review_status');
        $review = Review::sole();
        $this->assertSame(10, $review->rating);
        $this->assertSame('Game of Thrones', $review->movie->title);
        $this->assertSame('Loved the world building.', $review->body);
        $this->assertNull($review->hidden_at);
        $this->assertTrue($member->is($review->user));
        $this->assertDatabaseCount('watchlist_items', 0);

        $this->post(route('reviews.store', ['tv-series', 'tt0944947']), ['rating' => 1])
            ->assertSessionHasErrors('rating');
        $this->assertSame(10, Review::sole()->rating);
    }

    public function test_a_rating_alone_is_valid_and_watchlist_removal_preserves_it(): void
    {
        $target = ['anime', 'tt0434665'];
        $this->actingAs(User::factory()->create())->putJson(route('watchlist.store', $target))->assertOk();
        $this->post(route('reviews.store', $target), ['rating' => 1])->assertSessionHasNoErrors();
        $this->deleteJson(route('watchlist.destroy', $target))->assertOk();
        $this->assertDatabaseHas('reviews', ['rating' => 1, 'body' => null]);
        $this->assertDatabaseCount('movies', 1);
    }

    public function test_invalid_ratings_text_and_titles_are_rejected_without_writing_data(): void
    {
        $this->actingAs(User::factory()->create());
        $url = route('reviews.store', ['movies', 'tt1877830']);
        foreach ([null, 0, 11, '4.5', 'great', [8]] as $rating) {
            $this->postJson($url, compact('rating'))->assertUnprocessable()->assertJsonValidationErrors('rating');
        }
        $this->post($url, ['rating' => 5, 'body' => str_repeat('x', 2001)])->assertSessionHasErrors('body');
        $this->post(route('reviews.store', ['movies', 'tt0944947']), ['rating' => 4])->assertNotFound();
        $this->assertDatabaseCount('movies', 0);
    }

    public function test_only_the_author_can_change_or_delete_a_review(): void
    {
        $review = Review::factory()->create(['rating' => 4]);
        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $other) {
            $this->actingAs($other)->patch(route('reviews.update', $review), ['rating' => 10])->assertForbidden();
            $this->delete(route('reviews.destroy', $review))->assertForbidden();
        }
        $this->assertSame(4, $review->refresh()->rating);

        $this->actingAs($review->user)->patch(route('reviews.update', $review), ['rating' => -1])
            ->assertSessionHasErrors('rating');
        $this->patch(route('reviews.update', $review), ['rating' => 9, 'body' => 'Worth a second watch.'])
            ->assertSessionHas('review_status');
        $this->assertDatabaseHas('reviews', ['rating' => 9, 'body' => 'Worth a second watch.']);
        $this->patch(route('reviews.update', $review), ['rating' => 7, 'body' => ''])->assertSessionHasNoErrors();
        $this->assertNull($review->refresh()->body);
        $this->delete(route('reviews.destroy', $review))->assertSessionHas('review_status');
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseHas('movies', ['id' => $review->movie_id]);
    }
}

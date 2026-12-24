<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ReviewModerationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_only_admins_can_read_the_moderation_queue_and_change_visibility(): void
    {
        $review = Review::factory()->create();
        $url = route('admin.reviews.update', $review);
        $this->get(route('admin.reviews.index'))->assertRedirectToRoute('login');
        $this->patchJson($url, ['hidden' => true])->assertUnauthorized();
        $this->actingAs($review->user)->get(route('admin.reviews.index'))->assertForbidden();
        $this->patch($url, ['hidden' => true])->assertForbidden();
        $this->assertNull($review->refresh()->hidden_at);
    }

    public function test_moderation_changes_public_text_and_score_without_rewriting_the_authors_entry(): void
    {
        $movie = Movie::factory()->create(['catalogue_id' => 'tt1877830']);
        $review = Review::factory()->for($movie)->create(['rating' => 2, 'body' => 'Original comment']);
        Review::factory()->for($movie)->create(['rating' => 8, 'body' => null]);
        $admin = User::factory()->admin()->create();
        $page = route('movies.show', 'tt1877830');
        $url = route('admin.reviews.update', $review);
        $this->actingAs($admin)->get(route('admin.reviews.index'))->assertOk()->assertSee('Original comment')->assertSee('Hide');
        $this->patch($url, ['hidden' => 'invalid'])->assertSessionHasErrors('hidden');
        $this->patch($url, ['hidden' => true, 'body' => 'Forged', 'rating' => 10])->assertSessionHas('review_status');
        $this->assertSame('Original comment', $review->refresh()->body);
        $this->assertSame(2, $review->rating);
        $this->get($page)->assertSee('8.0/10 · 1 rating')->assertDontSee('Original comment');
        $this->actingAs($review->user)->patch(route('reviews.update', $review), ['rating' => 4, 'body' => 'Changed by author', 'hidden_at' => null]);
        $this->assertNotNull($review->refresh()->hidden_at);
        $this->actingAs($admin)->get(route('admin.reviews.index'))->assertSee('Restore')->assertSee('Changed by author');
        $this->patch($url, ['hidden' => false])->assertSessionHas('review_status');
        $this->get($page)->assertSee('6.0/10 · 2 ratings')->assertSee('Changed by author');
    }
}

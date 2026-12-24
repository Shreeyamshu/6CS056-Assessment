<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_overview_counts_ratings_and_written_reviews_separately(): void
    {
        $this->withoutVite();
        $admin = User::factory()->admin()->create();
        $review = Review::factory()->create(['body' => 'Good story']);
        Review::factory()->create(['body' => null]);
        $review->user->watchlist()->attach($review->movie);

        $this->actingAs($admin)->get(route('admin'))->assertOk()
            ->assertViewHas('stats', ['Accounts' => 3, 'Watchlist saves' => 1, 'Ratings' => 2, 'Written reviews' => 1])
            ->assertSee($review->movie->title)->assertSee(route('admin.reviews.index'))->assertSee('The Batman');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReviewLibraryTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_account_history_only_lists_the_signed_in_members_ratings_without_external_requests(): void
    {
        $mine = Review::factory()->create(['body' => null, 'rating' => 9]);
        $other = Review::factory()->create(['body' => 'Someone else']);
        $this->get(route('reviews.index'))->assertRedirectToRoute('login');
        $this->actingAs($mine->user)->get(route('account'))->assertOk()->assertSee(route('reviews.index'));
        $this->get(route('reviews.index', ['user_id' => $other->user_id]))->assertOk()
            ->assertSee('9/10')->assertSee($mine->movie->title)->assertDontSee('Someone else')
            ->assertSee(route('movies.show', $mine->movie->catalogue_id).'#reviews');
        Http::assertNothingSent();
    }

    public function test_empty_history_offers_a_link_to_discovery(): void
    {
        $this->actingAs(User::factory()->create())->get(route('reviews.index'))->assertOk()
            ->assertSee('No ratings yet')->assertSee(route('discover'));
    }
}

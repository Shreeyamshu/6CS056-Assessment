<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ReviewPageTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_see_public_scores_and_escaped_text_only_for_this_title(): void
    {
        $movie = Movie::factory()->create(['catalogue_id' => 'tt1877830']);
        $review = Review::factory()->for($movie)->create(['rating' => 8, 'body' => '<script>unsafe()</script>']);
        Review::factory()->for($movie)->create(['rating' => 9, 'body' => null]);
        Review::factory()->for($movie)->create(['rating' => 1, 'body' => 'Hidden comment', 'hidden_at' => now()]);
        Review::factory()->create(['body' => 'Another film']);

        $this->get(route('movies.show', 'tt1877830'))->assertOk()
            ->assertSee('8.5/10 · 2 ratings')->assertSee('Sign in to rate')
            ->assertSee($review->user->name)->assertDontSee($review->user->email)
            ->assertSee($review->body)->assertDontSee($review->body, false)
            ->assertDontSee('Hidden comment')->assertDontSee('Another film');
    }

    public function test_a_member_has_a_personal_form_even_when_their_review_is_hidden(): void
    {
        $movie = Movie::factory()->create(['catalogue_id' => 'tt1877830']);
        $review = Review::factory()->for($movie)->create(['body' => 'Under review', 'hidden_at' => now()]);
        $this->actingAs($review->user)->get(route('movies.show', 'tt1877830'))->assertOk()
            ->assertSee('No ratings yet')->assertSee('Hidden by a moderator')->assertSee('Under review')
            ->assertSee('Save changes')->assertSee('Confirm deletion');
        $this->actingAs(User::factory()->create())->get(route('movies.show', 'tt1877830'))->assertOk()
            ->assertSee('Submit rating')->assertDontSee('Under review')->assertDontSee('Confirm deletion');
    }

    public function test_guest_returns_to_the_review_section_after_login(): void
    {
        $user = User::factory()->create();
        $url = route('reviews.return', ['anime', 'tt0434665']);
        $this->get($url)->assertRedirectToRoute('login');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect($url);
        $this->get($url)->assertRedirect(route('anime.show', 'tt0434665').'#reviews');
    }

    public function test_older_pages_keep_the_overall_score_and_do_not_repeat_the_latest_review(): void
    {
        $movie = Movie::factory()->create(['catalogue_id' => 'tt1877830']);
        Review::factory()->for($movie)->create(['rating' => 8, 'body' => 'Oldest review']);
        Review::factory()->for($movie)->count(5)->create(['rating' => 8, 'body' => 'Recent review']);
        $url = route('movies.show', 'tt1877830');
        $this->get($url)->assertOk()->assertSee('Older reviews')->assertDontSee('Oldest review');
        $this->get($url.'?page=2')->assertOk()->assertSee('8.0/10 · 6 ratings')
            ->assertSee('Oldest review')->assertDontSee('Recent review');
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_can_find_a_featured_movie_or_start_with_a_mood(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('The Batman')
            ->assertSee(route('movies.show', 'tt1877830'))
            ->assertSee(route('discover', ['mood' => 'Romantic']))
            ->assertSee(route('login'));
    }

    public function test_member_can_move_between_account_and_catalogue(): void
    {
        $member = User::factory()->make();

        $this->actingAs($member)->get(route('home'))->assertOk()->assertSee(route('account'))->assertDontSee('Sign in');
        $this->get(route('account'))->assertOk()->assertSee('Explore movies');
    }

    public function test_combined_filters_match_the_maximum_runtime_inclusively(): void
    {
        $query = ['mood' => 'Feel-good', 'genre' => 'Comedy', 'minutes' => 100];

        $this->get(route('discover', $query))->assertOk()
            ->assertSee('The Grand Budapest Hotel')->assertSee('Inside Out')
            ->assertDontSee('Soul')->assertDontSee('The Batman')->assertSee('2 films');
    }

    public function test_live_search_returns_only_the_results_fragment_and_finds_directors(): void
    {
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('discover', ['q' => 'nOLan', 'genre' => 'Sci-Fi']))
            ->assertOk()->assertSee('Inception')->assertSee('Interstellar')
            ->assertDontSee('Oppenheimer')->assertDontSee('<header', false);
    }

    public function test_search_by_partial_title_finds_matching_films(): void
    {
        $this->get(route('discover', ['q' => 'pirited']))->assertOk()->assertSee('Spirited Away')->assertSee('1 film');
    }

    public function test_an_empty_search_result_escapes_user_input_and_offers_a_reset(): void
    {
        $query = '<script>alert(1)</script>';

        $this->get(route('discover', ['q' => $query]))->assertOk()
            ->assertSee('No titles match')->assertSee('Show all titles')
            ->assertSee($query)->assertDontSee($query, false);
    }

    public static function invalidFilters(): array
    {
        return [
            'negative duration' => ['minutes', -1],
            'unknown mood' => ['mood', 'Other'],
            'unknown genre' => ['genre', 'other'],
            'structured query' => ['q', ['nested']],
            'long query' => ['q', str_repeat('a', 101)],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_malformed_filters_return_422(string $key, mixed $value): void
    {
        $this->get(route('discover', [$key => $value]))->assertUnprocessable();
    }

    public function test_film_details_include_the_matching_trailer_and_exclude_self_from_related_titles(): void
    {
        $this->get(route('movies.show', 'tt1877830'))->assertOk()
            ->assertSee('Matt Reeves')->assertSee('mqqft2x_Aa4')
            ->assertSee('More like this')->assertDontSee(route('movies.show', 'tt1877830'));
    }

    public function test_an_unknown_movie_returns_404(): void
    {
        $this->get(route('movies.show', 'unknown'))->assertNotFound();
    }

    public function test_surprise_redirects_to_a_real_film(): void
    {
        $response = $this->get(route('surprise'))->assertRedirect();

        $this->get($response->headers->get('Location'))->assertOk()->assertSee('Directed by');
    }
}

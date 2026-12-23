<?php

namespace Tests\Feature;

use Illuminate\Support\Collection;
use Tests\TestCase;

class SectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_home_has_a_row_and_a_link_for_each_section(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(['What’s your mood?', route('movies'), 'Oppenheimer', route('tv-series'), 'Stranger Things', route('anime'), 'Jujutsu Kaisen']);
    }

    public function test_sections_have_distinct_titles_and_scoped_filters(): void
    {
        $this->get(route('tv-series'))->assertOk()
            ->assertSee('Stranger Things')->assertSee('Sherlock')
            ->assertSee(route('discover', ['type' => 'tv-series']))
            ->assertDontSee('Jujutsu Kaisen')->assertDontSee('The Batman');

        $this->get(route('anime'))->assertOk()
            ->assertSee('Bleach: Thousand-Year Blood War')->assertSee('Death Note')
            ->assertSee(route('movies.show', 'tt0245429'))
            ->assertDontSee('Sherlock')->assertDontSee('The Batman');

        $this->get(route('movies'))->assertOk()
            ->assertSee('Spirited Away')->assertSee('The Batman')
            ->assertDontSee('Jujutsu Kaisen')->assertDontSee('Sherlock');
    }

    public function test_details_use_episode_lengths_and_recommend_titles_in_the_same_section(): void
    {
        $this->get(route('anime.show', 'tt14986406'))->assertOk()
            ->assertSee('~25 min / ep')->assertSee('1sygUhb8Q2Y')
            ->assertSee(route('anime.show', 'tt0434665'))
            ->assertDontSee('Directed by')->assertDontSee('Stranger Things');

        $this->get(route('tv-series.show', 'tt4574334'))->assertOk()
            ->assertSee('~65 min / ep')->assertSee('b9EkMc79ZSU')->assertSee('More like this');

        $this->get(route('anime.show', 'tt4574334'))->assertNotFound();
        $this->get(route('movies.show', 'tt14986406'))->assertNotFound();
        $this->get(route('anime.show', 'tt0245429'))->assertNotFound();
    }

    public function test_search_includes_each_anime_movie_once_and_validates_type(): void
    {
        $this->get(route('discover'))->assertOk()
            ->assertSee('Stranger Things')->assertSee('Jujutsu Kaisen')
            ->assertViewHas('films', fn (Collection $films): bool => $films->where('title', 'Spirited Away')->count() === 1);
        $this->get(route('discover', ['type' => 'anime', 'q' => 'spirited']))->assertOk()->assertSee('Spirited Away');
        $this->get(route('discover', ['type' => 'unknown']))->assertUnprocessable();
    }

    public function test_live_search_combines_type_genre_and_episode_length(): void
    {
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('discover', ['type' => 'anime', 'genre' => 'Action', 'minutes' => 25]))
            ->assertOk()->assertSee('Jujutsu Kaisen')->assertSee('Attack on Titan')
            ->assertDontSee('Demon Slayer')->assertDontSee('Death Note')->assertDontSee('<header', false);
    }

    public function test_surprise_respects_the_selected_section(): void
    {
        $response = $this->get(route('surprise', ['type' => 'tv-series']))->assertRedirect();
        $this->get($response->headers->get('Location'))->assertOk()->assertSee('TV Series details');
    }
}

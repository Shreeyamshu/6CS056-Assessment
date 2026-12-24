<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Mood;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MoodDiscoveryTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_active_genre_rules_apply_to_home_and_live_filtering(): void
    {
        $mood = Mood::factory()->create(['name' => 'Unsettling']);
        $mood->genres()->attach(Genre::where('name', 'Horror')->sole());

        $this->get(route('home'))->assertOk()->assertSee('Unsettling');
        $url = route('discover', ['mood' => 'Unsettling']);
        $this->get($url)->assertOk()->assertSee('Get Out')->assertDontSee('La La Land');
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')->get($url)
            ->assertOk()->assertSee('Get Out')->assertDontSee('The Batman');

        $mood->update(['active' => false]);
        $this->get(route('home'))->assertDontSee('Unsettling');
        $this->get($url)->assertUnprocessable();
    }

    public function test_renaming_an_original_mood_preserves_its_picks_until_genres_are_assigned(): void
    {
        $mood = Mood::where('name', 'Romantic')->sole();
        $mood->update(['name' => 'Date night']);
        $url = route('discover', ['mood' => 'Date night']);
        $this->get($url)->assertSee('La La Land')->assertDontSee('Get Out');
        $mood->genres()->attach(Genre::where('name', 'Horror')->sole());
        $this->get($url)->assertDontSee('La La Land')->assertSee('Get Out');
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SpotlightTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_publish_and_reorder_four_distinct_titles_on_the_homepage(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.spotlight.edit'))->assertOk()->assertSee('The Batman');
        $slots = ['tt0245429', 'tt0434665', 'tt0944947', 'tt1877830'];
        $this->put(route('admin.spotlight.update'), compact('slots'))->assertSessionHasNoErrors();
        $this->get(route('home'))->assertSeeInOrder(['Spirited Away', 'Bleach', 'Game of Thrones', 'The Batman', 'What’s your mood?']);
        $this->put(route('admin.spotlight.update'), ['slots' => array_reverse($slots)])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertSeeInOrder(['The Batman', 'Game of Thrones', 'Bleach', 'Spirited Away', 'What’s your mood?']);
        $this->assertDatabaseCount('movies', 4);
    }

    public function test_non_admins_and_invalid_submissions_cannot_replace_the_spotlight(): void
    {
        $url = route('admin.spotlight.update');
        $this->actingAs(User::factory()->create())->put($url, ['slots' => config('cinema.spotlight')])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $this->put($url, ['slots' => ['invalid']])->assertSessionHasErrors(['slots', 'slots.0']);
        $this->put($url, ['slots' => array_fill(0, 4, 'tt0245429')])->assertSessionHasErrors('slots.0');
        $this->assertDatabaseCount('spotlight_slots', 0);
    }
}

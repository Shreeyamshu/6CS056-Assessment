<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Mood;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class GenreVisibilityTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admins_can_hide_and_restore_genre_filters_without_affecting_mood_matches(): void
    {
        $this->withoutVite();
        $horror = Genre::where('name', 'Horror')->sole();
        $mood = Mood::factory()->create(['name' => 'Chills']);
        $mood->genres()->attach($horror);
        $all = Genre::all();
        $url = route('admin.genres.update');
        $search = route('discover', ['genre' => 'Horror']);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.moods.index'))
            ->assertOk()->assertSee($url);
        $this->put($url, ['visible' => $all->except($horror->id)->modelKeys()])->assertRedirectToRoute('admin.moods.index');
        $this->get(route('discover', ['mood' => 'Chills']))->assertOk()->assertSee('Get Out')
            ->assertViewHas('genres', fn (Collection $genres): bool => ! $genres->contains('Horror'));
        $this->get($search)->assertUnprocessable();

        $this->put($url, ['visible' => $all->modelKeys()])->assertRedirectToRoute('admin.moods.index');
        $this->get($search)->assertOk()->assertSee('Get Out');
    }

    public function test_permissions_and_validation_protect_the_genre_list(): void
    {
        $url = route('admin.genres.update');
        $this->put($url)->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create())->put($url)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->put($url, ['visible' => []])->assertInvalid('visible');
        $this->put($url, ['visible' => [-1]])->assertInvalid('visible.0');
        $this->assertDatabaseMissing('genres', ['visible' => false]);
    }
}

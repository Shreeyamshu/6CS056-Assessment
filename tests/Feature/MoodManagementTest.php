<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Mood;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MoodManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_members_cannot_view_or_modify_admin_mood_settings(): void
    {
        $mood = Mood::firstOrFail();
        $this->get(route('admin.moods.index'))->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create())->get(route('admin.moods.index'))->assertForbidden();
        $this->post(route('admin.moods.store'))->assertForbidden();
        $this->put(route('admin.moods.update', $mood))->assertForbidden();
        $this->delete(route('admin.moods.destroy', $mood))->assertForbidden();
        $this->assertModelExists($mood);
    }

    public function test_admin_can_create_change_hide_and_delete_a_mood_without_deleting_genres(): void
    {
        $genre = Genre::where('name', 'Adventure')->sole();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.moods.create'))->assertOk()->assertSee('Adventure');
        $data = ['name' => 'Explore', 'active' => 1, 'genres' => [$genre->id], 'original_tag' => 'Epic'];
        $this->post(route('admin.moods.store'), $data)->assertRedirectToRoute('admin.moods.index');
        $mood = Mood::where('name', 'Explore')->sole();
        $this->assertNull($mood->original_tag);
        $this->get(route('admin.moods.edit', $mood))->assertOk()->assertSee('Explore');
        $this->get(route('admin.moods.index'))->assertOk()->assertSee('Explore');
        $this->get(route('home'))->assertSee(route('discover', ['mood' => 'Explore']));
        $this->put(route('admin.moods.update', $mood), ['active' => 0, 'name' => 'Expedition'] + $data)->assertSessionHasNoErrors();
        $this->assertFalse($mood->refresh()->active);
        $this->assertSame('Expedition', $mood->name);
        $this->get(route('home'))->assertDontSee('Expedition');
        $this->delete(route('admin.moods.destroy', $mood))->assertRedirectToRoute('admin.moods.index');
        $this->assertDatabaseMissing('genre_mood', ['mood_id' => $mood->id]);
        $this->assertModelExists($genre);
    }

    public function test_custom_rules_reject_duplicates_and_invalid_or_missing_genres(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $url = route('admin.moods.store');
        $this->post($url, ['name' => 'Epic', 'active' => 1])->assertSessionHasErrors(['name', 'genres']);
        $this->post($url, ['name' => 'New', 'active' => 1, 'genres' => [-1]])->assertSessionHasErrors('genres.0');
        $this->assertDatabaseMissing('moods', ['name' => 'New']);
    }
}

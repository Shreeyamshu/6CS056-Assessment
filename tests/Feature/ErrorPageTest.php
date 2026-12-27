<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['app.debug' => false]);
    }

    public function test_missing_title_offers_navigation_back_to_discover(): void
    {
        $this->get(route('movies.show', 'tt0000000'))->assertNotFound()
            ->assertSee('Page not found')->assertSee(route('discover'))->assertSee('Back to home');
    }

    public function test_a_stale_filter_can_be_reset_without_echoing_the_input(): void
    {
        $this->get(route('discover', ['genre' => 'removed-genre']))->assertUnprocessable()
            ->assertSee('Check your selection')->assertDontSee('removed-genre')->assertSee(route('discover'));
    }

    public function test_permission_denial_keeps_the_dashboard_private(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin'))->assertForbidden()
            ->assertSee('Access restricted')->assertDontSee('Latest ratings');
    }

    public function test_json_requests_retain_machine_readable_error_responses(): void
    {
        $this->getJson(route('movies.show', 'tt0000000'))->assertNotFound()
            ->assertJsonStructure(['message'])->assertDontSee('Back to home');
    }
}

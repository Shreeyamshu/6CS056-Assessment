<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MemberAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_suspension_blocks_new_logins_and_restoring_the_account_allows_login(): void
    {
        $member = User::factory()->create(['suspended_at' => now()]);
        $login = ['email' => $member->email, 'password' => 'password'];
        $this->post(route('login.store'), $login)->assertSessionHasErrors('email');
        $this->assertGuest();
        $member->suspended_at = null;
        $member->save();
        $this->post(route('login.store'), $login)->assertRedirectToRoute('account');
        $this->assertAuthenticatedAs($member);
    }

    public function test_suspension_ends_existing_access_including_background_requests(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get(route('account'))->assertOk();
        $member->suspended_at = now();
        $member->save();
        $this->putJson(route('watchlist.store', ['movies', 'tt1877830']))->assertForbidden();
        $this->assertGuest();
        $this->assertDatabaseCount('watchlist_items', 0);
        $this->actingAs($member)->get(route('account'))->assertRedirectToRoute('login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_session_checks_identify_only_the_active_member_and_reject_stale_access(): void
    {
        $member = User::factory()->create();
        $session = route('account.session');

        $this->getJson($session)->assertUnauthorized();
        $this->actingAs($member)->getJson($session)->assertOk()->assertExactJson(['member' => $member->id])
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('watchlist.index'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->getJson($session)->assertUnauthorized();

        $member->suspended_at = now();
        $member->save();
        $this->actingAs($member)->getJson($session)->assertForbidden();
        $this->assertGuest();
    }
}

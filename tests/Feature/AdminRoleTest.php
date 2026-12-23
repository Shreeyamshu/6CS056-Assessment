<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminRoleTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_new_members_cannot_access_administration(): void
    {
        $member = User::factory()->create()->refresh();

        $this->assertSame('member', $member->role);
        $this->assertFalse($member->can('access-admin'));
    }

    public function test_only_the_confirmed_account_gets_admin_access(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();

        $this->artisan('cinematch:promote', ['email' => $member->email])
            ->expectsConfirmation("Grant admin access to account #{$member->id} ({$member->email})?", 'yes')
            ->assertSuccessful();

        $this->assertTrue($member->refresh()->can('access-admin'));
        $this->assertFalse($other->refresh()->can('access-admin'));
    }

    public function test_declining_promotion_keeps_the_member_role(): void
    {
        $member = User::factory()->create();

        $this->artisan('cinematch:promote', ['email' => $member->email])
            ->expectsConfirmation("Grant admin access to account #{$member->id} ({$member->email})?", 'no')
            ->assertFailed();

        $this->assertSame('member', $member->refresh()->role);
    }

    public function test_an_unknown_email_cannot_create_an_admin(): void
    {
        $this->artisan('cinematch:promote', ['email' => 'unknown@example.test'])->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}

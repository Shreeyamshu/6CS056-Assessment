<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_only_admins_can_find_suspend_and_restore_a_member(): void
    {
        $this->withoutVite();
        $member = User::factory()->create(['email' => 'viewer@example.test']);
        $admin = User::factory()->admin()->create();
        $url = route('admin.members.update', $member);
        $this->get(route('admin.members.index'))->assertRedirectToRoute('login');
        $this->actingAs($member)->get(route('admin.members.index'))->assertForbidden();
        $this->patch($url, ['suspended' => true])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.members.index', ['q' => 'viewer@']))
            ->assertOk()->assertSee($member->email)->assertDontSee($admin->email);
        $this->patch($url, ['suspended' => 'invalid'])->assertSessionHasErrors('suspended');
        $this->patch($url, ['suspended' => true, 'role' => 'admin'])->assertSessionHas('admin_status');
        $this->assertNotNull($member->refresh()->suspended_at);
        $this->assertSame('member', $member->role);
        $this->patch($url, ['suspended' => false])->assertSessionHas('admin_status');
        $this->assertNull($member->refresh()->suspended_at);
    }

    public function test_administrators_cannot_lock_themselves_or_each_other_out(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        foreach ([$admin, User::factory()->admin()->create()] as $target) {
            $this->patch(route('admin.members.update', $target), ['suspended' => true])->assertForbidden();
            $this->assertNull($target->refresh()->suspended_at);
        }
    }
}

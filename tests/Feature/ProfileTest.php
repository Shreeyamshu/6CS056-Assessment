<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_must_sign_in_to_edit_or_update_a_profile(): void
    {
        $this->get(route('profile.edit'))->assertRedirectToRoute('login');
        $this->patch(route('profile.update'))->assertRedirectToRoute('login');
    }

    public function test_members_can_only_edit_their_own_details_and_cannot_change_roles(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $name = '<b>Sam</b>';

        $this->actingAs($user)->patch(route('profile.update'), [
            'id' => $other->id, 'name' => $name, 'email' => $user->email, 'role' => 'admin',
        ])->assertRedirectToRoute('account');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'member', 'name' => $name]);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => $other->name]);
        $this->assertNotNull($user->refresh()->email_verified_at);
        $this->get(route('profile.edit'))->assertOk()->assertSee($name)->assertDontSee($name, false);
    }

    public function test_changing_the_email_with_the_current_password_resets_verification(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Sam', 'email' => 'New@Example.test', 'current_password' => 'password',
        ])->assertRedirectToRoute('account');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'new@example.test', 'email_verified_at' => null]);
    }

    public static function invalidChanges(): array
    {
        return [
            'invalid fields' => ['', 'bad', '', ['name', 'email']],
            'duplicate email' => ['Sam', 'Taken@example.test', 'password', ['email']],
            'missing password' => ['Sam', 'new@example.test', '', ['current_password']],
            'wrong password' => ['Sam', 'new@example.test', 'wrong', ['current_password']],
        ];
    }

    /** @param list<string> $errors */
    #[DataProvider('invalidChanges')]
    public function test_invalid_changes_leave_the_profile_intact(string $name, string $email, string $password, array $errors): void
    {
        $user = User::factory()->create();
        User::factory()->create(['email' => 'taken@example.test']);

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $name, 'email' => $email, 'current_password' => $password,
        ])->assertInvalid($errors);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email, 'name' => $user->name]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_can_reach_both_forms(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('register'));
        $this->get(route('register'))->assertOk()->assertSee('Confirm password');
    }

    public function test_signup_signs_in_a_member_and_ignores_a_forged_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Alex',
            'email' => 'Alex@example.test',
            'password' => 'Cinema!789',
            'password_confirmation' => 'Cinema!789',
            'role' => 'admin',
        ]);

        $response->assertRedirectToRoute('account');
        $member = User::sole();
        $this->assertAuthenticatedAs($member);
        $this->assertSame('member', $member->role);
        $this->assertSame('alex@example.test', $member->email);
        $this->assertTrue(Hash::check('Cinema!789', $member->password));
    }

    public static function invalidDetails(): array
    {
        return [
            'blank name' => ['name', '', 'The name field is required.'],
            'invalid address' => ['email', 'invalid', 'The email field must be a valid email address.'],
            'short password' => ['password', 'short', 'The password field must be at least 8 characters.'],
            'different confirmation' => ['password_confirmation', 'something-else', 'The password field confirmation does not match.'],
        ];
    }

    #[DataProvider('invalidDetails')]
    public function test_invalid_signup_details_do_not_create_accounts(string $field, string $value, string $message): void
    {
        $data = ['name' => 'Alex', 'email' => 'alex@example.test', 'password' => 'Cinema!789', 'password_confirmation' => 'Cinema!789'];
        $data[$field] = $value;

        $response = $this->post(route('register.store'), $data);

        $response->assertSessionHasErrors([str_replace('_confirmation', '', $field) => $message]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_an_existing_email_regardless_of_case(): void
    {
        User::factory()->create(['email' => 'alex@example.test']);

        $this->post(route('register.store'), [
            'email' => 'ALEX@example.test', 'name' => 'Alex',
            'password' => 'Cinema!789', 'password_confirmation' => 'Cinema!789',
        ])->assertSessionHasErrors(['email' => 'The email has already been taken.']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_passwords_longer_than_the_bcrypt_byte_limit_are_rejected_at_registration(): void
    {
        $password = str_repeat("\u{1F3AC}", 19);

        $this->post(route('register.store'), [
            'name' => 'Alex', 'email' => 'alex@example.test',
            'password' => $password, 'password_confirmation' => $password,
        ])->assertSessionHasErrors(['password' => 'Use a shorter password. The limit is 72 bytes, and some characters take more than one byte.']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_sign_in_does_not_ignore_extra_bytes_after_a_valid_password(): void
    {
        $password = str_repeat("\u{1F3AC}", 18);
        $member = User::factory()->create(['password' => $password]);

        $this->post(route('login.store'), ['email' => $member->email, 'password' => $password.'extra'])
            ->assertSessionHasErrors(['email' => 'The email or password is incorrect.']);

        $this->assertGuest();
    }

    public function test_members_can_sign_in_with_their_password(): void
    {
        $member = User::factory()->create(['password' => 'Cinema!789']);

        $response = $this->post(route('login.store'), ['email' => strtoupper($member->email), 'password' => 'Cinema!789']);

        $response->assertRedirectToRoute('account');
        $this->assertAuthenticatedAs($member);
    }

    public function test_repeated_wrong_passwords_temporarily_limit_login(): void
    {
        $this->freezeTime();
        $user = User::factory()->create(['password' => 'Cinema!789']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'incorrect'])
                ->assertSessionHasErrors(['email' => 'The email or password is incorrect.']);
        }
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'Cinema!789'])
            ->assertSessionHasErrors(['email' => 'Too many attempts. Try again in a minute.']);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'Cinema!789'])
            ->assertRedirectToRoute('account');
        $this->assertAuthenticatedAs($user);
    }

    public function test_guests_are_sent_to_sign_in_for_private_pages(): void
    {
        $this->get(route('account'))->assertRedirectToRoute('login');
        $this->get(route('admin'))->assertRedirectToRoute('login');
    }

    public function test_account_escapes_the_name_and_hides_admin_links_from_members(): void
    {
        $member = User::factory()->create(['name' => '<em>Alex</em>']);

        $this->actingAs($member)->get(route('account'))->assertOk()
            ->assertSee($member->name)->assertDontSee($member->name, false)
            ->assertDontSee(route('admin'));
    }

    public function test_a_member_cannot_open_the_admin_url_directly(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin'))->assertForbidden();
    }

    public function test_admins_have_a_visible_link_and_can_view_administration(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('account'))->assertOk()->assertSee(route('admin'));
        $this->get(route('admin'))->assertOk()->assertSee('Administration');
    }

    public function test_sign_out_requires_post_and_clears_private_session_data(): void
    {
        $this->actingAs(User::factory()->create())->withSession(['private' => 'value']);

        $this->get(route('logout'))->assertMethodNotAllowed();
        $this->post(route('logout'))->assertRedirectToRoute('login')->assertSessionMissing('private');
        $this->assertGuest();
    }
}

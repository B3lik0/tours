<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_a_reset_link_is_sent_for_an_existing_account(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->post(route('password.email', ['locale' => 'es']), ['email' => 'ana@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status', __('passwords.sent', [], 'es'));

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_the_reset_request_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();

        User::factory()->create(['email' => 'ana@example.com']);

        $existing = $this->post(route('password.email', ['locale' => 'es']), ['email' => 'ana@example.com']);
        $unknown = $this->post(route('password.email', ['locale' => 'es']), ['email' => 'nobody@example.com']);

        $existing->assertRedirect()->assertSessionHas('status', __('passwords.sent', [], 'es'));
        $unknown->assertRedirect()->assertSessionHas('status', __('passwords.sent', [], 'es'));

        Notification::assertCount(1);
    }

    public function test_a_user_can_reset_the_password_with_a_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->post(route('password.email', ['locale' => 'es']), ['email' => 'ana@example.com']);

        $token = null;

        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use (&$token): bool {
                $token = $notification->token;

                return true;
            }
        );

        $this->assertNotNull($token);

        $this->post(route('password.update', ['locale' => 'es']), [
            'token' => $token,
            'email' => 'ana@example.com',
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertRedirect(route('login', ['locale' => 'es']))
            ->assertSessionHas('status', __('passwords.reset', [], 'es'));

        $user->refresh();

        $this->assertTrue(Hash::check('brand-new-password', $user->password));
        $this->assertFalse(Hash::check('password', $user->password));
    }

    public function test_an_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->post(route('password.update', ['locale' => 'es']), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_the_new_password_must_have_at_least_ten_characters(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->post(route('password.update', ['locale' => 'es']), [
            'token' => 'whatever',
            'email' => $user->email,
            'password' => 'ninechars',
            'password_confirmation' => 'ninechars',
        ])->assertSessionHasErrors('password');
    }

    public function test_reset_requests_are_throttled_per_ip(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('password.email', ['locale' => 'es']), ['email' => 'nobody@example.com'])
                ->assertSessionHas('status');
        }

        $this->post(route('password.email', ['locale' => 'es']), ['email' => 'nobody@example.com'])
            ->assertSessionHasErrors('email');
    }
}

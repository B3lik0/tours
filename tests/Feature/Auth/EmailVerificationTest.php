<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_an_unverified_user_is_redirected_from_the_account_page(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('account', ['locale' => 'es']))
            ->assertRedirect(route('verification.notice', ['locale' => 'es']));
    }

    public function test_the_verification_notice_page_renders(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('verification.notice', ['locale' => 'en']))
            ->assertOk()
            ->assertSee('Verify your email')
            ->assertSee($user->email);
    }

    public function test_a_valid_signed_link_verifies_the_email(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'locale' => 'es',
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)
            ->get($url)
            ->assertRedirect(route('home', ['locale' => 'es']));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_a_verified_user_is_sent_home_from_the_verification_notice(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('verification.notice', ['locale' => 'en']))
            ->assertRedirect(route('home', ['locale' => 'en']));
    }

    public function test_resending_the_mail_for_a_verified_user_redirects_home(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('verification.send', ['locale' => 'es']))
            ->assertRedirect(route('home', ['locale' => 'es']));
    }

    public function test_a_tampered_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'locale' => 'es',
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $tampered = str_replace(
            sha1($user->getEmailForVerification()),
            sha1('someone-else@example.com'),
            $url
        );

        $this->actingAs($user)
            ->get($tampered)
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_the_verification_mail_can_be_resent_with_throttling(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create([
            'language' => 'es',
        ]);

        $this->actingAs($user);

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post(route('verification.send', ['locale' => 'es']))
                ->assertSessionHas('status', __('auth.verification_sent', [], 'es'));
        }

        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 6);

        $this->post(route('verification.send', ['locale' => 'es']))
            ->assertSessionHasErrors('email');

        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 6);
    }
}

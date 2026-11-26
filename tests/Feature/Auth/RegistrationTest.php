<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Register;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_registration_creates_a_customer_and_sends_the_verification_email(): void
    {
        Notification::fake();

        Livewire::test(Register::class, ['locale' => 'es'])
            ->set('name', 'Ana López')
            ->set('email', 'ana@example.com')
            ->set('password', 'correct-horse-battery')
            ->set('password_confirmation', 'correct-horse-battery')
            ->set('terms', true)
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('verification.notice', ['locale' => 'es']));

        $user = User::query()->where('email', 'ana@example.com')->firstOrFail();

        $this->assertSame('customer', $user->rol_id);
        $this->assertSame('es', $user->language);
        $this->assertTrue($user->activo);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('correct-horse-battery', $user->password));
        $this->assertNotSame('correct-horse-battery', $user->password);
        $this->assertAuthenticatedAs($user);

        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_registration_rejects_a_duplicate_email(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        Livewire::test(Register::class, ['locale' => 'es'])
            ->set('name', 'Otra Ana')
            ->set('email', 'ana@example.com')
            ->set('password', 'correct-horse-battery')
            ->set('password_confirmation', 'correct-horse-battery')
            ->set('terms', true)
            ->call('register')
            ->assertHasErrors(['email' => 'unique']);

        $this->assertSame(1, User::query()->count());
    }

    public function test_registration_rejects_a_password_shorter_than_ten_characters(): void
    {
        Livewire::test(Register::class, ['locale' => 'es'])
            ->set('name', 'Ana López')
            ->set('email', 'ana@example.com')
            ->set('password', 'ninechars')
            ->set('password_confirmation', 'ninechars')
            ->set('terms', true)
            ->call('register')
            ->assertHasErrors(['password']);

        $this->assertSame(0, User::query()->count());
    }

    public function test_registration_requires_accepting_the_terms(): void
    {
        Livewire::test(Register::class, ['locale' => 'es'])
            ->set('name', 'Ana López')
            ->set('email', 'ana@example.com')
            ->set('password', 'correct-horse-battery')
            ->set('password_confirmation', 'correct-horse-battery')
            ->set('terms', false)
            ->call('register')
            ->assertHasErrors(['terms' => 'accepted']);

        $this->assertSame(0, User::query()->count());
    }

    public function test_role_and_active_are_not_exposed_or_settable_from_the_request(): void
    {
        $component = Livewire::test(Register::class, ['locale' => 'es']);

        $properties = array_keys($component->instance()->all());

        $this->assertNotContains('rol_id', $properties);
        $this->assertNotContains('activo', $properties);

        $this->expectException(PublicPropertyNotFoundException::class);
        $component->set('rol_id', 'admin');
    }

    public function test_verification_email_is_localized_with_the_user_language(): void
    {
        $spanish = User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.com', 'language' => 'es']);
        $english = User::factory()->create(['name' => 'Ann', 'email' => 'ann@example.com', 'language' => 'en']);

        $spanishMail = (new VerifyEmailNotification)->toMail($spanish);
        $englishMail = (new VerifyEmailNotification)->toMail($english);

        $this->assertSame(__('auth.verify_email_subject', [], 'es'), $spanishMail->subject);
        $this->assertSame(__('auth.verify_email_subject', [], 'en'), $englishMail->subject);
        $this->assertStringContainsString('/es/email/verify/', (string) $spanishMail->actionUrl);
        $this->assertStringContainsString('/en/email/verify/', (string) $englishMail->actionUrl);
    }
}

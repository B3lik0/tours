<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Login;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_a_user_can_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'correct-horse-battery',
            'remember_token' => null,
        ]);

        Livewire::test(Login::class, ['locale' => 'es'])
            ->set('email', 'ana@example.com')
            ->set('password', 'correct-horse-battery')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('home', ['locale' => 'es']));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_still_honors_a_stored_intended_url(): void
    {
        User::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'correct-horse-battery',
        ]);

        $intended = route('cart', ['locale' => 'es']);
        session(['url.intended' => $intended]);

        Livewire::test(Login::class, ['locale' => 'es'])
            ->set('email', 'ana@example.com')
            ->set('password', 'correct-horse-battery')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect($intended);

        $this->assertAuthenticated();
    }

    public function test_login_regenerates_the_session(): void
    {
        User::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'correct-horse-battery',
        ]);

        $before = session()->getId();

        Livewire::test(Login::class, ['locale' => 'es'])
            ->set('email', 'ana@example.com')
            ->set('password', 'correct-horse-battery')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertNotSame($before, session()->getId());
    }

    public function test_remember_me_sets_the_remember_token(): void
    {
        $user = User::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'correct-horse-battery',
            'remember_token' => null,
        ]);

        Livewire::test(Login::class, ['locale' => 'es'])
            ->set('email', 'ana@example.com')
            ->set('password', 'correct-horse-battery')
            ->set('remember', true)
            ->call('login')
            ->assertHasNoErrors();

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_wrong_credentials_show_the_generic_error(): void
    {
        User::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'correct-horse-battery',
        ]);

        $component = Livewire::test(Login::class, ['locale' => 'es'])
            ->set('email', 'ana@example.com')
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
        $this->assertSame(
            __('auth.failed', [], 'es'),
            $component->instance()->getErrorBag()->first('email')
        );
    }

    public function test_inactive_users_get_the_same_error_as_wrong_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'correct-horse-battery',
            'activo' => false,
        ]);

        $component = Livewire::test(Login::class, ['locale' => 'es'])
            ->set('email', 'ana@example.com')
            ->set('password', 'correct-horse-battery')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
        $this->assertFalse($user->activo);
        $this->assertSame(
            __('auth.failed', [], 'es'),
            $component->instance()->getErrorBag()->first('email')
        );
    }

    public function test_login_is_throttled_after_five_failed_attempts_per_email_and_ip(): void
    {
        User::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'correct-horse-battery',
        ]);
        User::factory()->create([
            'email' => 'beto@example.com',
            'password' => 'correct-horse-battery',
        ]);

        $component = Livewire::test(Login::class, ['locale' => 'es'])
            ->set('email', 'ana@example.com')
            ->set('password', 'wrong-password');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $component->call('login')->assertHasErrors(['email']);
        }

        $component->call('login')->assertHasErrors(['email']);
        $this->assertStringContainsString(
            'Demasiados intentos',
            (string) $component->instance()->getErrorBag()->first('email')
        );

        Livewire::test(Login::class, ['locale' => 'es'])
            ->set('email', 'beto@example.com')
            ->set('password', 'correct-horse-battery')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_login_errors_are_localized(): void
    {
        User::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'correct-horse-battery',
        ]);

        $component = Livewire::test(Login::class, ['locale' => 'en'])
            ->set('email', 'ana@example.com')
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertSame(
            __('auth.failed', [], 'en'),
            $component->instance()->getErrorBag()->first('email')
        );
    }
}

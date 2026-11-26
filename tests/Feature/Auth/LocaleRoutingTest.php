<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LocaleRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_required_route_names_exist(): void
    {
        foreach ([
            'login',
            'register',
            'logout',
            'password.request',
            'password.reset',
            'password.email',
            'password.update',
            'verification.notice',
            'verification.verify',
            'verification.send',
            'account',
        ] as $name) {
            $this->assertTrue(Route::has($name), "Missing route: {$name}");
        }
    }

    public function test_auth_pages_are_rendered_in_the_requested_locale(): void
    {
        $this->get('/es/login')
            ->assertOk()
            ->assertSee(__('auth.login_title', [], 'es'))
            ->assertSee('lang="es"', false);

        $this->get('/en/login')
            ->assertOk()
            ->assertSee(__('auth.login_title', [], 'en'))
            ->assertSee('lang="en"', false);
    }

    public function test_only_spanish_and_english_are_valid_locales(): void
    {
        $this->get('/fr/login')->assertNotFound();
    }

    public function test_guests_are_redirected_to_the_locale_aware_login(): void
    {
        $this->get('/es/account')->assertRedirect(route('login', ['locale' => 'es']));
        $this->get('/en/account')->assertRedirect(route('login', ['locale' => 'en']));
    }

    public function test_logout_is_post_only(): void
    {
        $route = Route::getRoutes()->getByName('logout');

        $this->assertSame(['POST'], $route->methods());
    }
}

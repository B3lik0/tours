<?php

namespace Tests\Feature\Site;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderAuthStateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_guest_header_shows_login_and_register_but_not_account_or_logout(): void
    {
        $this->get('/es')
            ->assertOk()
            ->assertSee('Iniciar sesión')
            ->assertSee('Crear cuenta')
            ->assertDontSee('Mi cuenta')
            ->assertDontSee('Cerrar sesión');
    }

    public function test_signed_in_user_keeps_session_on_public_pages_and_header_reflects_it(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/es/tours/chichen-itza-clasico')
            ->assertOk()
            ->assertSee('Mi cuenta')
            ->assertSee('Cerrar sesión')
            ->assertDontSee('Iniciar sesión')
            ->assertDontSee('Crear cuenta');

        $this->assertAuthenticatedAs($user);
    }

    public function test_signed_in_header_is_translated_to_english(): void
    {
        $this->actingAs(User::factory()->create())->get('/en')
            ->assertOk()
            ->assertSee('My account')
            ->assertSee('Log out')
            ->assertDontSee('Create account');
    }
}

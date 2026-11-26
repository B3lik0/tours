<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_logout_invalidates_the_session_and_regenerates_the_token(): void
    {
        $user = User::factory()->create();
        $token = session()->token();

        $this->actingAs($user)
            ->withSession(['cart' => ['item-1']])
            ->post(route('logout', ['locale' => 'es']))
            ->assertRedirect(route('login', ['locale' => 'es']));

        $this->assertGuest();
        $this->assertGuest('web');
        $this->assertNull(auth()->user());
        $this->assertNotSame($token, session()->token());
        $this->assertArrayNotHasKey('cart', session()->all());
    }

    public function test_logout_requires_authentication(): void
    {
        $this->post(route('logout', ['locale' => 'en']))
            ->assertRedirect(route('login', ['locale' => 'en']));

        $this->assertGuest();
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MakeAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_it_promotes_a_user_after_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'ana@example.com',
            'rol_id' => 'customer',
        ]);

        $this->artisan('user:make-admin', ['email' => 'ana@example.com'])
            ->expectsConfirmation('Give the admin role to ana@example.com?', 'yes')
            ->assertSuccessful();

        $this->assertSame('admin', $user->fresh()->rol_id);
    }

    public function test_it_promotes_a_user_with_the_force_option(): void
    {
        $user = User::factory()->create([
            'email' => 'ana@example.com',
            'rol_id' => 'customer',
        ]);

        $this->artisan('user:make-admin', ['email' => 'ana@example.com', '--force' => true])
            ->assertSuccessful();

        $this->assertSame('admin', $user->fresh()->rol_id);
    }

    public function test_it_does_nothing_when_the_confirmation_is_declined(): void
    {
        $user = User::factory()->create([
            'email' => 'ana@example.com',
            'rol_id' => 'customer',
        ]);

        $this->artisan('user:make-admin', ['email' => 'ana@example.com'])
            ->expectsConfirmation('Give the admin role to ana@example.com?', 'no')
            ->assertFailed();

        $this->assertSame('customer', $user->fresh()->rol_id);
    }

    public function test_it_fails_for_an_unknown_email(): void
    {
        $this->artisan('user:make-admin', ['email' => 'nobody@example.com', '--force' => true])
            ->expectsOutput('No user found with that email address.')
            ->assertFailed();
    }

    public function test_it_keeps_an_existing_admin_as_admin(): void
    {
        User::factory()->create([
            'email' => 'ana@example.com',
            'rol_id' => 'admin',
        ]);

        $this->artisan('user:make-admin', ['email' => 'ana@example.com', '--force' => true])
            ->expectsOutput('ana@example.com is already an admin.')
            ->assertSuccessful();
    }
}

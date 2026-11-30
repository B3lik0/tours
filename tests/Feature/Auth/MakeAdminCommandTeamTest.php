<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MakeAdminCommandTeamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_it_creates_the_first_admin_when_there_are_zero_admins(): void
    {
        $user = User::factory()->create([
            'email' => 'ana@example.com',
            'rol_id' => 'customer',
        ]);

        $this->assertSame(0, User::query()->where('rol_id', 'admin')->count());

        $this->artisan('user:make-admin', ['email' => 'ana@example.com', '--force' => true])
            ->assertSuccessful();

        $this->assertSame('admin', $user->fresh()->rol_id);
        $this->assertSame(1, AuditLog::query()->count());

        $audit = AuditLog::query()->sole();

        $this->assertNull($audit->actor_id);
        $this->assertSame('user.role.changed', $audit->action);
        $this->assertSame('user', $audit->entity_type);
        $this->assertSame($user->id, $audit->entity_id);
        $this->assertStringContainsString('"rol_id":"customer"', (string) $audit->before_snapshot);
        $this->assertStringContainsString('"rol_id":"admin"', (string) $audit->after_snapshot);
        $this->assertStringContainsString('"activo":true', (string) $audit->after_snapshot);
        $this->assertStringNotContainsStringIgnoringCase('password', (string) $audit->before_snapshot.(string) $audit->after_snapshot);
        $this->assertStringNotContainsString('remember_token', (string) $audit->before_snapshot.(string) $audit->after_snapshot);
    }

    public function test_it_keeps_an_existing_admin_idempotent_without_an_extra_audit_row(): void
    {
        $admin = User::factory()->create([
            'email' => 'ana@example.com',
            'rol_id' => 'admin',
        ]);

        $this->artisan('user:make-admin', ['email' => 'ana@example.com', '--force' => true])
            ->expectsOutput('ana@example.com is already an admin.')
            ->assertSuccessful();

        $this->assertSame('admin', $admin->fresh()->rol_id);
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_it_promotes_a_customer_through_the_team_manager(): void
    {
        $user = User::factory()->create([
            'email' => 'ana@example.com',
            'rol_id' => 'customer',
            'activo' => true,
            'remember_token' => 'original-token',
        ]);

        $this->artisan('user:make-admin', ['email' => 'ana@example.com'])
            ->expectsConfirmation('Give the admin role to ana@example.com?', 'yes')
            ->assertSuccessful();

        $user->refresh();

        $this->assertSame('admin', $user->rol_id);
        $this->assertNotSame('original-token', $user->remember_token);
        $this->assertDatabaseHas('audit_log', [
            'action' => 'user.role.changed',
            'entity_id' => $user->id,
            'actor_id' => null,
        ]);
    }
}

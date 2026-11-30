<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Services\Admin\TeamManager;
use Database\Seeders\CatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class TeamAccessTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_the_admin_login(): void
    {
        $this->get('/admin/users')->assertRedirect('/admin/login');
    }

    public function test_customers_and_staff_cannot_open_the_team_resource(): void
    {
        $this->actingAs($this->customer())->get('/admin/users')->assertForbidden();
        $this->actingAs($this->staff())->get('/admin/users')->assertForbidden();
    }

    public function test_admin_can_open_the_team_resource(): void
    {
        $this->actingAs($this->admin())->get('/admin/users')->assertOk();
    }

    public function test_policies_grant_the_team_abilities_only_to_admins(): void
    {
        $admin = $this->admin();
        $staff = $this->staff();
        $customer = $this->customer();

        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertTrue($admin->can('create', User::class));
        $this->assertTrue($admin->can('changeRole', $customer));
        $this->assertTrue($admin->can('deactivate', $customer));
        $this->assertTrue($admin->can('reactivate', $customer));
        $this->assertTrue($admin->can('sendPasswordResetLink', $customer));

        $this->assertFalse($staff->can('viewAny', User::class));
        $this->assertFalse($staff->can('create', User::class));
        $this->assertFalse($staff->can('changeRole', $customer));
        $this->assertFalse($staff->can('deactivate', $customer));
        $this->assertFalse($staff->can('reactivate', $customer));
        $this->assertFalse($staff->can('sendPasswordResetLink', $customer));

        $this->assertFalse($customer->can('viewAny', User::class));
    }

    public function test_every_team_service_action_rejects_a_staff_caller_server_side(): void
    {
        $staff = $this->staff();
        $customer = $this->customer();
        $inactive = User::factory()->create(['rol_id' => 'customer', 'activo' => false]);
        $manager = app(TeamManager::class);

        $this->actingAs($staff);

        $this->assertActionIsForbidden(fn () => $manager->createMember('Blocked', 'blocked@example.com', 'staff', 'es'));
        $this->assertActionIsForbidden(fn () => $manager->changeRole($customer, 'staff'));
        $this->assertActionIsForbidden(fn () => $manager->deactivate($customer));
        $this->assertActionIsForbidden(fn () => $manager->reactivate($inactive));
        $this->assertActionIsForbidden(fn () => $manager->sendPasswordResetLink($customer));

        $this->assertSame(0, User::query()->where('email', 'blocked@example.com')->count());
        $this->assertSame('customer', $customer->fresh()->rol_id);
        $this->assertTrue($customer->fresh()->activo);
        $this->assertFalse($inactive->fresh()->activo);
    }

    public function test_the_default_view_shows_the_team_only(): void
    {
        $admin = $this->admin();
        $staff = $this->staff();
        $customer = $this->customer();

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->assertCanSeeTableRecords([$admin, $staff])
            ->assertCanNotSeeTableRecords([$customer]);
    }

    public function test_the_audience_filter_reveals_customers(): void
    {
        $admin = $this->admin();
        $staff = $this->staff();
        $customer = $this->customer();

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->filterTable('audience', 'customers')
            ->assertCanSeeTableRecords([$customer])
            ->assertCanNotSeeTableRecords([$admin, $staff])
            ->filterTable('audience', 'all')
            ->assertCanSeeTableRecords([$admin, $staff, $customer]);
    }

    public function test_role_and_active_filters_and_search_work(): void
    {
        $admin = $this->admin();
        $staff = $this->staff();
        $inactiveStaff = User::factory()->create([
            'rol_id' => 'staff',
            'activo' => false,
            'email' => 'inactive@example.com',
        ]);

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->filterTable('rol_id', 'staff')
            ->assertCanSeeTableRecords([$staff, $inactiveStaff])
            ->assertCanNotSeeTableRecords([$admin])
            ->filterTable('rol_id')
            ->filterTable('activo', false)
            ->assertCanSeeTableRecords([$inactiveStaff])
            ->assertCanNotSeeTableRecords([$staff])
            ->filterTable('activo', null)
            ->searchTable('inactive@example.com')
            ->assertCanSeeTableRecords([$inactiveStaff])
            ->assertCanNotSeeTableRecords([$staff, $admin]);
    }

    /**
     * @param  callable(): mixed  $callback
     */
    private function assertActionIsForbidden(callable $callback): void
    {
        try {
            $callback();
            $this->fail('The team action should have rejected the staff caller.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
    }
}

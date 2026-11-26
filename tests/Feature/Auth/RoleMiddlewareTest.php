<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\EnsureRole;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);

        Route::middleware(['auth', EnsureRole::class.':admin,staff'])
            ->get('/_test/roles', fn () => 'allowed');

        Route::middleware(['auth', EnsureRole::class.':admin'])
            ->get('/_test/admin', fn () => 'allowed');
    }

    public function test_customers_are_denied(): void
    {
        $customer = User::factory()->create(['rol_id' => 'customer']);

        $this->actingAs($customer)->get('/_test/roles')->assertForbidden();
        $this->actingAs($customer)->get('/_test/admin')->assertForbidden();
    }

    public function test_staff_can_access_staff_routes_but_not_admin_routes(): void
    {
        $staff = User::factory()->create(['rol_id' => 'staff']);

        $this->actingAs($staff)->get('/_test/roles')->assertOk();
        $this->actingAs($staff)->get('/_test/admin')->assertForbidden();
    }

    public function test_admins_can_access_every_role_route(): void
    {
        $admin = User::factory()->create(['rol_id' => 'admin']);

        $this->actingAs($admin)->get('/_test/roles')->assertOk();
        $this->actingAs($admin)->get('/_test/admin')->assertOk();
    }

    public function test_role_helpers_match_the_stored_role(): void
    {
        $customer = User::factory()->create(['rol_id' => 'customer']);
        $staff = User::factory()->create(['rol_id' => 'staff']);
        $admin = User::factory()->create(['rol_id' => 'admin']);

        $this->assertTrue($customer->hasRole('customer', 'staff'));
        $this->assertFalse($customer->hasRole('admin'));
        $this->assertFalse($customer->isAdmin());
        $this->assertFalse($customer->isStaff());

        $this->assertTrue($staff->isStaff());
        $this->assertFalse($staff->isAdmin());

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isStaff());
    }
}

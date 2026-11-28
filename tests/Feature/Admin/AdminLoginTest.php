<?php

namespace Tests\Feature\Admin;

use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

/**
 * The team signs in from its own page (/admin/login), separate from the
 * customers' login. Both use the same users table and session guard.
 */
class AdminLoginTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_guests_opening_the_panel_go_to_the_admin_login_and_not_to_the_customer_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_the_admin_login_page_is_available_to_guests(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    public function test_an_admin_can_sign_in_from_the_admin_login(): void
    {
        $admin = $this->admin();

        Livewire::test(Login::class)
            ->fillForm(['email' => $admin->email, 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_staff_member_can_sign_in_from_the_admin_login(): void
    {
        $staff = $this->staff();

        Livewire::test(Login::class)
            ->fillForm(['email' => $staff->email, 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($staff);
    }

    public function test_a_customer_cannot_sign_in_from_the_admin_login(): void
    {
        $customer = $this->customer();

        Livewire::test(Login::class)
            ->fillForm(['email' => $customer->email, 'password' => 'password'])
            ->call('authenticate');

        $this->assertGuest();
    }

    public function test_an_inactive_admin_cannot_sign_in_from_the_admin_login(): void
    {
        $inactive = $this->inactiveAdmin();

        Livewire::test(Login::class)
            ->fillForm(['email' => $inactive->email, 'password' => 'password'])
            ->call('authenticate');

        $this->assertGuest();
    }

    public function test_a_wrong_password_does_not_sign_in(): void
    {
        $admin = $this->admin();

        Livewire::test(Login::class)
            ->fillForm(['email' => $admin->email, 'password' => 'not-the-password'])
            ->call('authenticate');

        $this->assertGuest();
    }
}

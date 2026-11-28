<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_customers_cannot_access_the_panel(): void
    {
        $this->actingAs($this->customer())->get('/admin')->assertForbidden();
    }

    public function test_inactive_admins_cannot_access_the_panel(): void
    {
        $this->actingAs($this->inactiveAdmin())->get('/admin')->assertForbidden();
    }

    public function test_staff_can_access_the_panel(): void
    {
        $this->actingAs($this->staff())->get('/admin')->assertOk();
    }

    public function test_admins_can_access_the_panel(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk();
    }

    public function test_staff_can_open_the_tour_editor_but_not_admin_only_pages(): void
    {
        $staff = $this->staff();
        $tour = $this->tour();

        $this->actingAs($staff)->get("/admin/tours/{$tour->id}/edit")->assertOk();
        $this->actingAs($staff)->get("/admin/tours/{$tour->id}/prices")->assertForbidden();
        $this->actingAs($staff)->get('/admin/amortization-settings')->assertForbidden();
        $this->actingAs($staff)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($staff)->get('/admin/price-histories')->assertForbidden();
    }

    public function test_admin_can_open_price_and_settings_pages(): void
    {
        $admin = $this->admin();
        $tour = $this->tour();

        $this->actingAs($admin)->get("/admin/tours/{$tour->id}/prices")->assertOk();
        $this->actingAs($admin)->get('/admin/amortization-settings')->assertOk();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($admin)->get('/admin/price-histories')->assertOk();
    }

    public function test_panel_is_spanish_by_default(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/tours')
            ->assertOk()
            ->assertSee('Catálogo');
    }

    public function test_panel_can_switch_to_english(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/tours?admin_locale=en')
            ->assertOk()
            ->assertSee('Catalogue');
    }

    public function test_preview_is_available_for_the_team_and_noindex(): void
    {
        $tour = $this->tour();
        $tour->update(['estado_codigo' => 'borrador']);

        $response = $this->actingAs($this->staff())->get("/admin/tours/{$tour->id}/preview?locale=es");

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Chichén Itzá clásico');
    }

    public function test_preview_is_forbidden_for_customers_and_guests_are_redirected(): void
    {
        $tour = $this->tour();

        $this->get("/admin/tours/{$tour->id}/preview")->assertRedirect('/es/login');
        $this->actingAs($this->customer())->get("/admin/tours/{$tour->id}/preview")->assertForbidden();
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\SiteSettings as SiteSettingsPage;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class SiteSettingsAdminTest extends TestCase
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
        $this->get('/admin/site-settings')->assertRedirect('/admin/login');
    }

    public function test_customers_cannot_open_the_settings_page(): void
    {
        $this->actingAs($this->customer())->get('/admin/site-settings')->assertForbidden();
    }

    public function test_staff_cannot_open_the_settings_page(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->get('/admin/site-settings')->assertForbidden();
        $this->assertFalse(SiteSettingsPage::canAccess());
    }

    public function test_admin_can_open_the_settings_page(): void
    {
        $this->actingAs($this->admin())->get('/admin/site-settings')->assertOk();
        $this->assertTrue(SiteSettingsPage::canAccess());
    }

    public function test_admin_saves_the_settings_with_audit_and_updated_by(): void
    {
        config([
            'site.contact.email' => '',
            'site.contact.whatsapp' => '',
            'site.social.facebook' => '',
            'site.social.instagram' => '',
            'mail.internal_to' => '',
        ]);

        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(SiteSettingsPage::class)
            ->fillForm([
                'contact_email' => 'hola@example.com',
                'contact_phone' => '+52 555 123 4567',
                'whatsapp_number' => '5215551234567',
                'facebook_url' => 'https://facebook.com/tours',
                'instagram_url' => 'https://instagram.com/tours',
                'internal_notice_email' => 'reservas@example.com',
                'billing_email' => 'facturas@example.com',
            ])
            ->call('save')
            ->assertHasNoErrors();

        foreach ([
            'contact_email' => 'hola@example.com',
            'contact_phone' => '+52 555 123 4567',
            'whatsapp_number' => '5215551234567',
            'facebook_url' => 'https://facebook.com/tours',
            'instagram_url' => 'https://instagram.com/tours',
            'internal_notice_email' => 'reservas@example.com',
            'billing_email' => 'facturas@example.com',
        ] as $key => $value) {
            $this->assertDatabaseHas('site_setting', [
                'key' => $key,
                'value' => $value,
                'updated_by' => $admin->id,
            ]);
        }

        $this->assertSame(7, AuditLog::query()
            ->where('action', 'site_setting.updated')
            ->where('entity_type', 'site_setting')
            ->where('actor_id', $admin->id)
            ->count());

        $audit = AuditLog::query()->where('action', 'site_setting.updated')->firstOrFail();
        $after = json_decode((string) $audit->after_snapshot, true);
        $this->assertIsArray($after);
        $this->assertContains($after['key'], [
            'contact_email',
            'contact_phone',
            'whatsapp_number',
            'facebook_url',
            'instagram_url',
            'internal_notice_email',
            'billing_email',
        ]);

        $this->get('/es/contact')
            ->assertOk()
            ->assertSee('hola@example.com')
            ->assertSee('https://wa.me/5215551234567', false);

        $this->get('/es')
            ->assertOk()
            ->assertSee('https://facebook.com/tours', false)
            ->assertSee('https://instagram.com/tours', false);
    }

    public function test_it_validates_emails_urls_and_whatsapp(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(SiteSettingsPage::class)
            ->fillForm([
                'contact_email' => 'not-an-email',
                'facebook_url' => 'http://facebook.com/tours',
                'instagram_url' => 'ftp://instagram.com/tours',
                'whatsapp_number' => '12345',
            ])
            ->call('save')
            ->assertHasErrors([
                'data.contact_email',
                'data.facebook_url',
                'data.instagram_url',
                'data.whatsapp_number',
            ]);

        $this->assertSame(0, SiteSetting::query()->count());
    }

    public function test_clearing_a_setting_removes_it_and_falls_back_to_config(): void
    {
        config(['site.contact.email' => 'config@example.com']);
        SiteSetting::create(['key' => 'contact_email', 'value' => 'saved@example.com']);

        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(SiteSettingsPage::class)
            ->fillForm(['contact_email' => ''])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('site_setting', ['key' => 'contact_email']);

        $this->assertDatabaseHas('audit_log', [
            'action' => 'site_setting.updated',
            'entity_type' => 'site_setting',
            'actor_id' => $admin->id,
        ]);

        $this->get('/es/contact')->assertOk()->assertSee('config@example.com');
    }

    public function test_saving_settings_through_the_panel_invalidates_the_cache(): void
    {
        config(['site.contact.email' => 'old@example.com']);

        $this->get('/es/contact')->assertOk()->assertSee('old@example.com');

        Livewire::actingAs($this->admin())
            ->test(SiteSettingsPage::class)
            ->fillForm(['contact_email' => 'new@example.com'])
            ->call('save')
            ->assertHasNoErrors();

        $this->get('/es/contact')->assertOk()->assertSee('new@example.com')->assertDontSee('old@example.com');
    }
}

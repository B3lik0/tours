<?php

namespace Tests\Feature\Site;

use App\Models\SiteSetting;
use App\Services\Content\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_absent_settings_fall_back_to_the_config_values(): void
    {
        config([
            'site.contact.email' => 'config@example.com',
            'site.contact.phone' => '+52 555 000 1111',
            'site.contact.whatsapp' => '+52 1 555 123 4567',
            'site.social.facebook' => 'https://facebook.com/tours',
            'site.social.instagram' => 'https://instagram.com/tours',
            'site.billing_email' => 'billing@example.com',
            'mail.internal_to' => 'team@example.com',
        ]);

        $settings = app(SiteSettings::class);

        $this->assertSame('config@example.com', $settings->get('contact_email'));
        $this->assertSame('+52 555 000 1111', $settings->get('contact_phone'));
        $this->assertSame('5215551234567', $settings->whatsappNumber());
        $this->assertSame('https://wa.me/5215551234567', $settings->whatsappUrl());
        $this->assertSame('billing@example.com', $settings->get('billing_email'));
        $this->assertSame('team@example.com', $settings->get('internal_notice_email'));

        $this->get('/es/contact')
            ->assertOk()
            ->assertSee('config@example.com')
            ->assertSee('+52 555 000 1111')
            ->assertSee('https://wa.me/5215551234567', false)
            ->assertSee('https://facebook.com/tours', false)
            ->assertSee('https://instagram.com/tours', false);
    }

    public function test_saved_settings_win_over_the_config_values(): void
    {
        config([
            'site.contact.email' => 'config@example.com',
            'site.contact.whatsapp' => '',
            'site.social.facebook' => '',
            'site.social.instagram' => '',
        ]);

        SiteSetting::create(['key' => 'contact_email', 'value' => 'saved@example.com']);
        SiteSetting::create(['key' => 'whatsapp_number', 'value' => '5215559876543']);
        SiteSetting::create(['key' => 'facebook_url', 'value' => 'https://facebook.com/saved']);
        SiteSetting::create(['key' => 'instagram_url', 'value' => 'https://instagram.com/saved']);

        $this->get('/es/contact')
            ->assertOk()
            ->assertSee('saved@example.com')
            ->assertDontSee('config@example.com')
            ->assertSee('https://wa.me/5215559876543', false)
            ->assertSee('https://facebook.com/saved', false)
            ->assertSee('https://instagram.com/saved', false);

        $this->get('/en/contact')->assertOk()->assertSee('https://wa.me/5215559876543', false);
    }

    public function test_the_footer_hides_social_and_whatsapp_links_when_they_are_not_set(): void
    {
        config([
            'site.contact.email' => '',
            'site.contact.phone' => '',
            'site.contact.whatsapp' => '',
            'site.social.facebook' => '',
            'site.social.instagram' => '',
        ]);

        $this->get('/es')
            ->assertOk()
            ->assertDontSee('https://wa.me/', false)
            ->assertDontSee('https://facebook.com', false)
            ->assertDontSee('https://instagram.com', false)
            ->assertDontSee(__('site.footer.social'));
    }

    public function test_saving_a_setting_invalidates_the_cached_values(): void
    {
        config(['site.contact.email' => 'config@example.com']);

        $this->get('/es/contact')->assertOk()->assertSee('config@example.com');

        SiteSetting::create(['key' => 'contact_email', 'value' => 'saved@example.com']);

        $this->get('/es/contact')->assertOk()->assertSee('saved@example.com')->assertDontSee('config@example.com');

        SiteSetting::query()->whereKey('contact_email')->first()?->update(['value' => 'updated@example.com']);

        $this->get('/es/contact')->assertOk()->assertSee('updated@example.com')->assertDontSee('saved@example.com');
    }
}

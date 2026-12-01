<?php

namespace Tests\Feature\Site;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaticPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_contact_page_shows_the_configured_details(): void
    {
        config([
            'site.contact.email' => 'hola@example.com',
            'site.contact.whatsapp' => '+52 1 555 123 4567',
        ]);

        $this->get('/es/contact')
            ->assertOk()
            ->assertSee('hola@example.com')
            ->assertSee('mailto:hola@example.com', false)
            ->assertSee('https://wa.me/5215551234567', false);

        $this->get('/en/contact')
            ->assertOk()
            ->assertSee('Write to us if you have questions before booking.');
    }

    public function test_contact_page_shows_a_placeholder_when_nothing_is_configured(): void
    {
        config([
            'site.contact.email' => '',
            'site.contact.whatsapp' => '',
        ]);

        $this->get('/es/contact')
            ->assertOk()
            ->assertSee('Pendiente de configurar');
    }

    public function test_legal_pages_render_in_both_languages(): void
    {
        $this->get('/es/terms')->assertOk()->assertSee('Términos y condiciones');
        $this->get('/en/terms')->assertOk()->assertSee('Terms and conditions');
        $this->get('/es/privacy')->assertOk()->assertSee('Aviso de privacidad');
        $this->get('/en/privacy')->assertOk()->assertSee('Privacy notice');
        $this->get('/es/cookies')->assertOk()->assertSee('Política de cookies');
        $this->get('/en/cookies')->assertOk()->assertSee('Cookie policy');
    }

    public function test_pages_include_canonical_and_hreflang_alternates(): void
    {
        $response = $this->get('/es/contact')->assertOk();

        $response->assertSee('<link rel="canonical"', false);
        $response->assertSee('hreflang="es"', false);
        $response->assertSee('hreflang="en"', false);
        $response->assertSee('hreflang="x-default"', false);
        $response->assertSee(route('contact', ['locale' => 'en']), false);
    }
}

<?php

namespace Tests\Feature\Site;

use App\Support\CookieConsent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class CookieNoticeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_notice_is_shown_in_spanish_with_accessible_attributes(): void
    {
        $this->get('/es')
            ->assertOk()
            ->assertSee('role="region"', false)
            ->assertSee('aria-label="Aviso de cookies"', false)
            ->assertSee('Usamos solo cookies necesarias para la sesión, el idioma y la moneda.', false)
            ->assertSee('Entendido')
            ->assertSee(route('legal', ['locale' => 'es', 'page' => 'cookies']), false)
            ->assertSee('action="'.route('cookie-notice.ack').'"', false)
            ->assertSee('print:hidden', false);
    }

    public function test_notice_is_translated_to_english(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('aria-label="Cookie notice"', false)
            ->assertSee('We only use cookies needed for your session, language and currency.', false)
            ->assertSee('Got it')
            ->assertSee('Cookie policy');
    }

    public function test_notice_is_hidden_when_the_cookie_is_present(): void
    {
        $this->withCookie(CookieConsent::COOKIE, '1')
            ->get('/es')
            ->assertOk()
            ->assertDontSee('Aviso de cookies')
            ->assertDontSee('Entendido');
    }

    public function test_acknowledgement_sets_a_first_party_cookie_for_365_days(): void
    {
        $response = $this->post('/cookie-notice');

        $response->assertRedirect();

        $cookie = $response->getCookie(CookieConsent::COOKIE, false);

        $this->assertNotNull($cookie);
        $this->assertSame('/', $cookie->getPath());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertFalse($cookie->isSecure());

        $seconds = $cookie->getExpiresTime() - time();

        $this->assertGreaterThanOrEqual(CookieConsent::LIFETIME_MINUTES * 60 - 60, $seconds);
        $this->assertLessThanOrEqual(CookieConsent::LIFETIME_MINUTES * 60, $seconds);

        $this->withUnencryptedCookie(CookieConsent::COOKIE, $cookie->getValue())
            ->get('/es')
            ->assertOk()
            ->assertDontSee('Aviso de cookies');
    }

    public function test_acknowledgement_cookie_is_secure_on_https(): void
    {
        $cookie = $this->post('https://localhost/cookie-notice')
            ->getCookie(CookieConsent::COOKIE, false);

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isSecure());
    }

    public function test_cookie_consent_helper_reads_the_cookie(): void
    {
        $request = Request::create('/');

        $this->assertFalse(CookieConsent::acknowledged($request));

        $request->cookies->set(CookieConsent::COOKIE, '1');
        $this->assertTrue(CookieConsent::acknowledged($request));

        $request->cookies->set(CookieConsent::COOKIE, '0');
        $this->assertFalse(CookieConsent::acknowledged($request));
    }
}

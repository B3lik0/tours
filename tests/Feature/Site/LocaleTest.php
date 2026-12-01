<?php

namespace Tests\Feature\Site;

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_root_redirects_from_the_accept_language_header(): void
    {
        $this->withHeader('Accept-Language', '')->get('/')->assertRedirect('/es');

        $this->withHeader('Accept-Language', 'en-US,en;q=0.9')->get('/')->assertRedirect('/en');
        $this->withHeader('Accept-Language', 'es-MX,es;q=0.9')->get('/')->assertRedirect('/es');
        $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')->get('/')->assertRedirect('/es');
    }

    public function test_supported_locales_are_served(): void
    {
        $this->get('/es/contact')->assertOk()->assertSee('Contacto');
        $this->get('/en/contact')->assertOk()->assertSee('Contact');
    }

    public function test_unknown_locale_returns_not_found(): void
    {
        $this->get('/fr/contact')->assertNotFound();
    }

    public function test_middleware_keeps_the_locale_in_the_session(): void
    {
        $this->get('/en/contact')->assertOk()->assertSessionHas('locale', 'en');
        $this->get('/es/contact')->assertOk()->assertSessionHas('locale', 'es');
    }

    public function test_language_switcher_links_to_the_same_page_in_the_other_language(): void
    {
        $this->get('/es/contact')
            ->assertOk()
            ->assertSee(route('contact', ['locale' => 'en']));
    }

    public function test_currency_switch_is_remembered_in_the_session(): void
    {
        $response = $this->from('/es/contact')->get('/es/currency/USD');

        $response->assertRedirect('/es/contact')->assertSessionHas('currency', 'USD');
        $this->assertNotNull($response->getCookie('currency'));

        $this->get('/es/contact')->assertOk();
        $this->assertSame('USD', session('currency'));
    }

    public function test_invalid_currency_returns_not_found(): void
    {
        $this->get('/es/currency/EUR')->assertNotFound();
    }

    public function test_middleware_uses_the_session_locale_when_the_route_has_none(): void
    {
        session(['locale' => 'en']);

        $request = Request::create('/livewire/update', 'POST');
        $request->setLaravelSession(session()->driver());

        (new SetLocale)->handle($request, fn () => response('ok'));

        $this->assertSame('en', app()->getLocale());
    }
}

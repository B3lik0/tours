<?php

namespace Tests\Feature\Site;

use App\Models\EstadoPagina;
use App\Models\Page;
use App\Models\PageTraduccion;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_the_migration_alone_creates_both_page_states(): void
    {
        $this->assertSame(2, EstadoPagina::query()->count());
        $this->assertDatabaseHas('estado_pagina', ['codigo' => 'borrador', 'activo' => true]);
        $this->assertDatabaseHas('estado_pagina', ['codigo' => 'publicado', 'activo' => true]);
    }

    public function test_the_page_seeder_creates_the_six_pages_in_both_languages_and_is_idempotent(): void
    {
        $this->assertSame(6, Page::query()->count());
        $this->assertSame(12, PageTraduccion::query()->count());

        $pages = Page::query()->with('translations')->get()->keyBy('slug');

        $this->assertSame(
            ['cancellation-refund', 'contact', 'cookies', 'home-hero', 'privacy', 'terms'],
            $pages->keys()->sort()->values()->all(),
        );

        foreach (['terms', 'privacy', 'cancellation-refund', 'cookies'] as $slug) {
            $this->assertTrue($pages[$slug]->is_legal, "{$slug} must be legal.");
        }

        foreach (['contact', 'home-hero'] as $slug) {
            $this->assertFalse($pages[$slug]->is_legal, "{$slug} must not be legal.");
        }

        foreach ($pages as $page) {
            $this->assertSame('borrador', $page->estado_codigo);
            $this->assertCount(2, $page->translations);

            foreach (['es', 'en'] as $locale) {
                $translation = $page->translation($locale);
                $this->assertNotNull($translation, "{$page->slug} is missing {$locale}.");
                $this->assertNotSame('', trim((string) $translation->title));
                $this->assertNotSame('', trim((string) $translation->body));
            }
        }

        $terms = $pages['terms'];
        $this->assertSame(__('site.legal.terms.title', [], 'es'), $terms->translation('es')->title);
        $this->assertSame(__('site.legal.terms.text', [], 'es'), $terms->translation('es')->body);
        $this->assertSame(__('site.legal.terms.title', [], 'en'), $terms->translation('en')->title);
        $this->assertSame(__('site.home.subtitle', [], 'es'), $pages['home-hero']->translation('es')->body);

        $this->seed(PageSeeder::class);
        $this->seed(PageSeeder::class);

        $this->assertSame(6, Page::query()->count());
        $this->assertSame(12, PageTraduccion::query()->count());
    }

    public function test_draft_pages_keep_the_provisional_text_on_the_public_site(): void
    {
        $terms = $this->page('terms');
        $terms->translation('es')->update(['title' => 'Borrador privado', 'body' => '<p>Borrador privado</p>']);

        $contact = $this->page('contact');
        $contact->translation('es')->update(['title' => 'Contacto borrador', 'body' => '<p>Contacto borrador</p>']);

        $hero = $this->page('home-hero');
        $hero->translation('es')->update(['title' => 'Héroe borrador', 'body' => 'Héroe borrador']);

        $this->get('/es/terms')
            ->assertOk()
            ->assertSee(__('site.legal.terms.text'))
            ->assertDontSee('Borrador privado');

        $this->get('/es/contact')
            ->assertOk()
            ->assertSee(__('site.contact.intro'))
            ->assertDontSee('Contacto borrador');

        $this->get('/es')
            ->assertOk()
            ->assertSee(__('site.home.title'))
            ->assertDontSee('Héroe borrador');
    }

    public function test_a_published_spanish_page_is_used_for_both_locales_when_english_is_missing(): void
    {
        $page = $this->page('terms');
        $page->translation('es')->update([
            'title' => 'Términos publicados',
            'body' => '<h2>Reglas</h2><p>Texto legal publicado.</p>',
        ]);
        $page->translation('en')->update(['title' => 'English draft', 'body' => null]);
        $page->update(['estado_codigo' => 'publicado']);

        $this->get('/es/terms')
            ->assertOk()
            ->assertSee('Términos publicados')
            ->assertSee('Texto legal publicado.')
            ->assertSee('Reglas')
            ->assertDontSee(__('site.legal.terms.text'));

        $this->get('/en/terms')
            ->assertOk()
            ->assertSee('Términos publicados')
            ->assertSee('Texto legal publicado.')
            ->assertDontSee(__('site.legal.terms.text', [], 'en'))
            ->assertDontSee('English draft');
    }

    public function test_published_pages_use_each_language_and_publish_their_meta_description(): void
    {
        $page = $this->page('privacy');
        $page->translation('es')->update([
            'title' => 'Privacidad publicada',
            'body' => '<p>Contenido de privacidad en español.</p>',
        ]);
        $page->translation('en')->update([
            'title' => 'Published privacy',
            'body' => '<p>Privacy content in English.</p>',
        ]);
        $page->update(['estado_codigo' => 'publicado']);

        $this->get('/es/privacy')
            ->assertOk()
            ->assertSee('Privacidad publicada')
            ->assertSee('Contenido de privacidad en español.')
            ->assertSee('Privacidad publicada · '.config('app.name'), false)
            ->assertSee('content="Contenido de privacidad en español."', false);

        $this->get('/en/privacy')
            ->assertOk()
            ->assertSee('Published privacy')
            ->assertSee('Privacy content in English.')
            ->assertDontSee('Contenido de privacidad en español.');
    }

    public function test_a_published_page_with_an_empty_body_falls_back_to_the_provisional_text(): void
    {
        $page = $this->page('cookies');
        $page->translation('es')->update(['body' => null]);
        $page->translation('en')->update(['body' => '']);
        $page->update(['estado_codigo' => 'publicado']);

        $this->get('/es/cookies')
            ->assertOk()
            ->assertSee(__('site.legal.cookies.text'));

        $this->get('/en/cookies')
            ->assertOk()
            ->assertSee(__('site.legal.cookies.text', [], 'en'));
    }

    public function test_saving_a_page_or_a_translation_invalidates_the_public_cache(): void
    {
        $page = $this->page('terms');
        $translation = $page->translation('es');
        $translation->update(['title' => 'Caché uno', 'body' => '<p>Versión uno</p>']);
        $page->update(['estado_codigo' => 'publicado']);

        $this->get('/es/terms')->assertOk()->assertSee('Versión uno');

        $translation->update(['body' => '<p>Versión dos</p>']);

        $this->get('/es/terms')->assertOk()->assertSee('Versión dos')->assertDontSee('Versión uno');

        $page->update(['estado_codigo' => 'borrador']);

        $this->get('/es/terms')
            ->assertOk()
            ->assertSee(__('site.legal.terms.text'))
            ->assertDontSee('Versión dos');
    }

    public function test_rendering_sanitizes_markup_that_reached_the_database(): void
    {
        $page = $this->page('terms');
        PageTraduccion::query()
            ->where('page_id', $page->id)
            ->where('idioma_codigo', 'es')
            ->update([
                'title' => 'Términos con ataque',
                'body' => '<p>Contenido seguro</p><script>alert("xss")</script><img src="x" onerror="alert(1)">',
            ]);
        $page->update(['estado_codigo' => 'publicado']);

        $this->get('/es/terms')
            ->assertOk()
            ->assertSee('Contenido seguro')
            ->assertDontSee('alert("xss")', false)
            ->assertDontSee('onerror', false);
    }

    public function test_the_published_contact_text_appears_above_the_contact_details(): void
    {
        config(['site.contact.email' => 'hola@example.com', 'site.contact.whatsapp' => '']);

        $page = $this->page('contact');
        $page->translation('es')->update([
            'title' => 'Hablemos',
            'body' => '<p>Texto de contacto publicado.</p>',
        ]);
        $page->update(['estado_codigo' => 'publicado']);

        $this->get('/es/contact')
            ->assertOk()
            ->assertSee('Hablemos')
            ->assertSeeInOrder(['Texto de contacto publicado.', 'hola@example.com']);
    }

    public function test_the_published_home_hero_replaces_the_provisional_title_and_subtitle(): void
    {
        $page = $this->page('home-hero');
        $page->translation('es')->update([
            'title' => 'Vive el Caribe',
            'body' => 'Reserva hoy y paga en línea.',
        ]);
        $page->translation('en')->update(['title' => 'English draft', 'body' => null]);
        $page->update(['estado_codigo' => 'publicado']);

        $this->get('/es')
            ->assertOk()
            ->assertSee('Vive el Caribe')
            ->assertSee('Reserva hoy y paga en línea.')
            ->assertDontSee(__('site.home.title'));

        $this->get('/en')
            ->assertOk()
            ->assertSee('Vive el Caribe')
            ->assertDontSee(__('site.home.title', [], 'en'));
    }

    private function page(string $slug): Page
    {
        return Page::query()->where('slug', $slug)->firstOrFail();
    }
}

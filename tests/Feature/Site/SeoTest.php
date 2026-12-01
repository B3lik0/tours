<?php

namespace Tests\Feature\Site;

use App\Models\Tour;
use App\Services\Seo\Sitemap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_robots_txt_allows_the_site_and_blocks_private_paths(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $content = (string) $response->getContent();

        $this->assertStringContainsString("User-agent: *\n", $content);
        $this->assertStringContainsString("Allow: /\n", $content);

        foreach ([
            '/admin',
            '/livewire',
            '/stripe',
            '/es/cart',
            '/en/cart',
            '/es/checkout',
            '/en/checkout',
            '/es/account',
            '/en/account',
            '/es/booking',
            '/en/booking',
        ] as $path) {
            $this->assertStringContainsString("Disallow: {$path}\n", $content);
        }

        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $content);
    }

    public function test_sitemap_is_valid_xml_with_both_namespaces(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = simplexml_load_string((string) $response->getContent());

        $this->assertNotFalse($xml);
        $this->assertSame('urlset', $xml->getName());

        $namespaces = $xml->getNamespaces(true);

        $this->assertArrayHasKey('', $namespaces);
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $namespaces['']);
        $this->assertArrayHasKey('xhtml', $namespaces);
        $this->assertSame('http://www.w3.org/1999/xhtml', $namespaces['xhtml']);
    }

    public function test_sitemap_lists_home_published_tours_legal_and_contact_pages_in_both_languages(): void
    {
        Tour::query()->where('slug', 'chichen-itza-clasico')->update(['estado_codigo' => 'borrador']);
        Tour::query()->where('slug', 'cenotes-sagrados')->update(['estado_codigo' => 'archivado']);

        $xml = simplexml_load_string((string) $this->get('/sitemap.xml')->getContent());

        $locations = [];

        foreach ($xml->url as $url) {
            $locations[] = (string) $url->loc;
        }

        sort($locations);

        $expected = [];

        foreach (['es', 'en'] as $locale) {
            $expected[] = route('home', ['locale' => $locale]);
            $expected[] = route('tour', ['locale' => $locale, 'slug' => 'isla-mujeres-catamaran']);

            foreach (['terms', 'privacy', 'cookies'] as $page) {
                $expected[] = route('legal', ['locale' => $locale, 'page' => $page]);
            }

            $expected[] = route('contact', ['locale' => $locale]);
        }

        sort($expected);

        $this->assertSame($expected, $locations);

        foreach ($locations as $location) {
            $this->assertDoesNotMatchRegularExpression(
                '#/admin|/cart|/checkout|/account|/booking|tours/chichen-itza-clasico|tours/cenotes-sagrados#',
                $location
            );
        }
    }

    public function test_every_sitemap_entry_has_both_alternates_and_x_default(): void
    {
        $xml = simplexml_load_string((string) $this->get('/sitemap.xml')->getContent());

        $tourEs = route('tour', ['locale' => 'es', 'slug' => 'isla-mujeres-catamaran']);
        $tourEn = route('tour', ['locale' => 'en', 'slug' => 'isla-mujeres-catamaran']);
        $tour = Tour::query()->where('slug', 'isla-mujeres-catamaran')->firstOrFail();

        $seenTourLastmod = 0;

        foreach ($xml->url as $url) {
            $links = [];

            foreach ($url->children('http://www.w3.org/1999/xhtml')->link as $link) {
                $attributes = $link->attributes();
                $links[(string) $attributes['hreflang']] = (string) $attributes['href'];
            }

            $this->assertArrayHasKey('es', $links);
            $this->assertArrayHasKey('en', $links);
            $this->assertArrayHasKey('x-default', $links);
            $this->assertSame($links['es'], $links['x-default'], 'x-default must point to the Spanish URL.');

            if (in_array((string) $url->loc, [$tourEs, $tourEn], true)) {
                $this->assertSame(['es' => $tourEs, 'en' => $tourEn, 'x-default' => $tourEs], $links);
                $this->assertSame($tour->updated_at->toAtomString(), (string) $url->lastmod);
                $seenTourLastmod++;
            }
        }

        $this->assertSame(2, $seenTourLastmod);
    }

    public function test_sitemap_is_cached_and_rebuilt_after_the_cache_is_cleared(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('tours/isla-mujeres-catamaran');

        $this->assertTrue(Cache::store('database')->has(Sitemap::CACHE_KEY));

        Tour::query()->where('slug', 'isla-mujeres-catamaran')->update(['estado_codigo' => 'archivado']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('tours/isla-mujeres-catamaran');

        Cache::store('database')->forget(Sitemap::CACHE_KEY);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('tours/isla-mujeres-catamaran');
    }
}

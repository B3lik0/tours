<?php

namespace Tests\Feature\Site;

use App\Models\FeeAmortizationConfig;
use App\Models\Tour;
use App\Models\TourTraduccion;
use App\Services\PriceResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class StructuredDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_tour_page_exposes_a_product_with_the_mxn_from_price(): void
    {
        $data = $this->structuredData('/es/tours/isla-mujeres-catamaran');

        $this->assertSame('https://schema.org', $data['@context']);
        $this->assertSame('Product', $data['@type']);
        $this->assertSame('Isla Mujeres en catamarán', $data['name']);
        $this->assertSame('es', $data['inLanguage']);
        $this->assertSame(route('tour', ['locale' => 'es', 'slug' => 'isla-mujeres-catamaran']), $data['url']);
        $this->assertSame(['https://placehold.co/1200x800?text=Isla+Mujeres'], $data['image']);
        $this->assertSame('MXN', $data['offers']['priceCurrency']);
        $this->assertSame('1500.00', $data['offers']['price']);
        $this->assertSame('https://schema.org/InStock', $data['offers']['availability']);
        $this->assertSame($data['url'], $data['offers']['url']);
    }

    public function test_the_offer_uses_the_selected_currency_and_its_decimals(): void
    {
        $data = $this->structuredData('/es/tours/isla-mujeres-catamaran', ['currency' => 'USD']);

        $this->assertSame('USD', $data['offers']['priceCurrency']);
        $this->assertSame('85.00', $data['offers']['price']);
    }

    public function test_the_offer_is_sold_out_when_no_future_departure_has_capacity(): void
    {
        $tour = Tour::query()->where('slug', 'isla-mujeres-catamaran')->firstOrFail();
        $tour->departures()->update(['estado_codigo' => 'cerrada']);

        $data = $this->structuredData('/es/tours/isla-mujeres-catamaran');

        $this->assertSame('https://schema.org/SoldOut', $data['offers']['availability']);
    }

    public function test_the_offer_uses_the_public_price_and_never_the_base_price_or_amortization(): void
    {
        FeeAmortizationConfig::query()
            ->where('moneda_codigo', 'MXN')
            ->update(['percentage_bp' => 100, 'rounding_rule' => 'ceil']);
        Cache::flush();

        $data = $this->structuredData('/es/tours/isla-mujeres-catamaran');

        $this->assertSame(
            sprintf('%d.%02d', intdiv(PriceResolver::publicPrice(150000, 'MXN'), 100), PriceResolver::publicPrice(150000, 'MXN') % 100),
            $data['offers']['price']
        );
        $this->assertArrayNotHasKey('base_price', $data['offers']);
        $this->assertArrayNotHasKey('fee_percentage_bp', $data['offers']);
        $this->assertArrayNotHasKey('amortization', $data);
    }

    public function test_a_tour_name_with_a_script_tag_cannot_break_out_of_the_json_ld_element(): void
    {
        $name = 'Tour </script><script>alert(1)</script>';

        TourTraduccion::query()
            ->whereIn('idioma_codigo', ['es', 'en'])
            ->whereIn('tour_id', Tour::query()->where('slug', 'isla-mujeres-catamaran')->select('id'))
            ->update(['name' => $name]);

        $response = $this->get('/es/tours/isla-mujeres-catamaran');
        $response->assertOk();

        $html = (string) $response->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);

        $data = $this->structuredData('/es/tours/isla-mujeres-catamaran');

        $this->assertSame($name, $data['name']);
    }

    public function test_home_page_exposes_website_and_organization(): void
    {
        $data = $this->structuredData('/en');

        $this->assertSame('https://schema.org', $data['@context']);

        $types = array_column($data['@graph'], '@type');

        $this->assertContains('WebSite', $types);
        $this->assertContains('Organization', $types);

        foreach ($data['@graph'] as $node) {
            $this->assertSame(config('app.name'), $node['name']);

            if ($node['@type'] === 'WebSite') {
                $this->assertSame(url('/en'), $node['url']);
                $this->assertSame('en', $node['inLanguage']);
            }

            if ($node['@type'] === 'Organization') {
                $this->assertSame(url('/'), $node['url']);
            }
        }
    }

    public function test_pages_expose_open_graph_and_twitter_meta_tags(): void
    {
        $tour = $this->get('/es/tours/isla-mujeres-catamaran');

        $tour->assertOk()
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('<meta property="og:site_name" content="Tours">', false)
            ->assertSee('<meta property="og:title" content="Isla Mujeres en catamarán · Tours">', false)
            ->assertSee('<meta property="og:url" content="'.url('/es/tours/isla-mujeres-catamaran').'">', false)
            ->assertSee('<meta property="og:locale" content="es_MX">', false)
            ->assertSee('<meta property="og:locale:alternate" content="en_US">', false)
            ->assertSee('<meta property="og:image" content="https://placehold.co/1200x800?text=Isla+Mujeres">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<meta name="twitter:title" content="Isla Mujeres en catamarán · Tours">', false)
            ->assertSee('<meta name="twitter:image" content="https://placehold.co/1200x800?text=Isla+Mujeres">', false);

        $this->get('/es')
            ->assertOk()
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:locale" content="es_MX">', false)
            ->assertSee('<meta name="twitter:card" content="summary">', false);
    }

    /**
     * @param  array<string, mixed>  $session
     * @return array<string, mixed>
     */
    private function structuredData(string $url, array $session = []): array
    {
        $response = $this->withSession($session)->get($url);
        $response->assertOk();

        $html = (string) $response->getContent();

        $headEnd = strpos($html, '</head>');
        $scriptPosition = strpos($html, '<script type="application/ld+json">');

        $this->assertNotFalse($headEnd);
        $this->assertNotFalse($scriptPosition);
        $this->assertLessThan($headEnd, $scriptPosition, 'JSON-LD must be rendered inside <head>.');

        $this->assertSame(1, preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches), 'The page must render exactly one JSON-LD script.');

        $data = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($data);

        return $data;
    }
}

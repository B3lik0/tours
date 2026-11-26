<?php

namespace Tests\Feature\Site;

use App\Models\CategoryPrice;
use App\Models\FeeAmortizationConfig;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_home_lists_only_published_tours(): void
    {
        Tour::query()->where('slug', 'chichen-itza-clasico')->update(['estado_codigo' => 'borrador']);

        $response = $this->get('/es');

        $response->assertOk()
            ->assertSee('Isla Mujeres en catamarán')
            ->assertSee('Cenotes sagrados')
            ->assertDontSee('Chichén Itzá clásico');
    }

    public function test_featured_tours_come_first_and_show_the_badge(): void
    {
        $response = $this->get('/es');

        $response->assertOk()
            ->assertSeeInOrder([
                'Isla Mujeres en catamarán',
                'Cenotes sagrados',
                'Chichén Itzá clásico',
            ]);

        $this->assertSame(2, substr_count($response->getContent(), 'Recomendado'));
    }

    public function test_from_price_is_the_lowest_public_price_in_each_currency(): void
    {
        $this->get('/es')
            ->assertOk()
            ->assertSee('1,500.00 MXN')
            ->assertSee('por persona');

        session(['currency' => 'USD']);

        $this->get('/en')
            ->assertOk()
            ->assertSee('Isla Mujeres Catamaran')
            ->assertSee('85.00 USD');
    }

    public function test_from_price_applies_the_currency_amortization(): void
    {
        FeeAmortizationConfig::query()
            ->where('moneda_codigo', 'MXN')
            ->update(['percentage_bp' => 430, 'rounding_rule' => 'ceil']);

        $this->get('/es')
            ->assertOk()
            ->assertSee('1,567.40 MXN');
    }

    public function test_from_price_is_cached_for_a_few_minutes(): void
    {
        $this->get('/es')->assertSee('1,500.00 MXN');

        $adult = ParticipantCategory::query()
            ->where('is_reference_from', true)
            ->firstOrFail();

        CategoryPrice::query()
            ->where('participant_category_id', $adult->id)
            ->where('moneda_codigo', 'MXN')
            ->update(['base_price' => 160000]);

        $this->get('/es')->assertSee('1,500.00 MXN');

        Cache::flush();

        $this->get('/es')->assertSee('1,600.00 MXN');
    }
}

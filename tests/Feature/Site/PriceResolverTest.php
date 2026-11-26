<?php

namespace Tests\Feature\Site;

use App\Models\Departure;
use App\Models\FeeAmortizationConfig;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\PriceResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceResolverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_departure_override_beats_the_category_base_price(): void
    {
        $tour = $this->tour();
        $adult = $this->adult($tour);
        $departure = $tour->departures()->orderBy('starts_at')->firstOrFail();

        $this->assertSame(175000, PriceResolver::unitPrice($adult, $departure, 'MXN'));
        $this->assertSame(9800, PriceResolver::unitPrice($adult, $departure, 'USD'));
    }

    public function test_category_base_price_is_used_when_the_departure_has_no_override(): void
    {
        $tour = $this->tour();
        $adult = $this->adult($tour);
        $departure = $this->departureWithoutOverride($tour);

        $this->assertSame(150000, PriceResolver::unitPrice($adult, $departure, 'MXN'));
        $this->assertSame(8500, PriceResolver::unitPrice($adult, $departure, 'USD'));
    }

    public function test_public_price_applies_amortization_and_returns_an_integer(): void
    {
        FeeAmortizationConfig::query()
            ->where('moneda_codigo', 'MXN')
            ->update(['percentage_bp' => 430, 'rounding_rule' => 'ceil']);

        $price = PriceResolver::publicPrice(150000, 'MXN');

        $this->assertIsInt($price);
        $this->assertSame(156740, $price);

        $tour = $this->tour();
        $adult = $this->adult($tour);

        $this->assertSame(156740, PriceResolver::unitPrice($adult, $this->departureWithoutOverride($tour), 'MXN'));
    }

    public function test_zero_basis_points_leave_the_price_unchanged(): void
    {
        $this->assertSame(150000, PriceResolver::publicPrice(150000, 'MXN'));
        $this->assertSame(8500, PriceResolver::publicPrice(8500, 'USD'));
    }

    public function test_from_price_is_the_lowest_public_price_of_future_open_departures(): void
    {
        $tour = $this->tour();

        $this->assertSame(150000, PriceResolver::fromPrice($tour, 'MXN'));
        $this->assertSame(8500, PriceResolver::fromPrice($tour, 'USD'));

        FeeAmortizationConfig::query()
            ->where('moneda_codigo', 'MXN')
            ->update(['percentage_bp' => 430, 'rounding_rule' => 'ceil']);

        $this->assertSame(156740, PriceResolver::fromPrice($tour, 'MXN'));
    }

    private function tour(): Tour
    {
        return Tour::query()->where('slug', 'isla-mujeres-catamaran')->firstOrFail();
    }

    private function adult(Tour $tour): ParticipantCategory
    {
        return $tour->categories()->where('is_reference_from', true)->firstOrFail();
    }

    private function departureWithoutOverride(Tour $tour): Departure
    {
        return $tour->departures()
            ->where('starts_at', '>', now())
            ->whereDoesntHave('prices')
            ->orderBy('starts_at')
            ->firstOrFail();
    }
}

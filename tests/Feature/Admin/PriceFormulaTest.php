<?php

namespace Tests\Feature\Admin;

use App\Models\FeeAmortizationConfig;
use App\Services\PriceResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class PriceFormulaTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_zero_basis_points_leave_mxn_and_usd_prices_unchanged(): void
    {
        $this->configure('MXN', 0, 'ceil');
        $this->configure('USD', 0, 'ceil');

        $this->assertSame(150000, PriceResolver::publicPrice(150000, 'MXN'));
        $this->assertSame(8500, PriceResolver::publicPrice(8500, 'USD'));
    }

    public function test_mxn_and_usd_prices_are_adjusted_upwards_with_ceil(): void
    {
        $this->configure('MXN', 430, 'ceil');
        $this->configure('USD', 630, 'ceil');

        $this->assertSame(156740, PriceResolver::publicPrice(150000, 'MXN'));
        $this->assertSame(9072, PriceResolver::publicPrice(8500, 'USD'));
    }

    public function test_rounding_rules_are_respected(): void
    {
        $this->configure('MXN', 430, 'floor');
        $this->assertSame(156739, PriceResolver::publicPrice(150000, 'MXN'));

        $this->configure('MXN', 430, 'round');
        $this->assertSame(156740, PriceResolver::publicPrice(150000, 'MXN'));

        $this->configure('MXN', 1, 'ceil');
        $this->assertSame(2, PriceResolver::publicPrice(1, 'MXN'));
    }

    public function test_upper_boundary_of_9999_basis_points_is_supported(): void
    {
        $this->configure('USD', 9999, 'ceil');

        $this->assertSame(1_000_000, PriceResolver::publicPrice(100, 'USD'));
        $this->assertSame(9_990_000, PriceResolver::publicPrice(999, 'USD'));
    }

    private function configure(string $currency, int $basisPoints, string $rounding): void
    {
        FeeAmortizationConfig::query()
            ->where('moneda_codigo', $currency)
            ->update(['percentage_bp' => $basisPoints, 'rounding_rule' => $rounding]);
    }
}

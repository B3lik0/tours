<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\AmortizationSettings;
use App\Models\FeeAmortizationConfig;
use App\Models\PriceHistory;
use App\Services\TourCatalog;
use Filament\Actions\Action;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class AmortizationTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_admin_updates_basis_points_with_effect_history_audit_and_cache_invalidation(): void
    {
        $admin = $this->admin();
        $tour = $this->tour();

        Cache::put("site:tour:{$tour->id}:from:MXN", 999999, now()->addMinutes(5));
        Cache::put("site:tour:{$tour->id}:from:USD", 999999, now()->addMinutes(5));

        Livewire::actingAs($admin)
            ->test(AmortizationSettings::class)
            ->fillForm([
                'MXN' => ['percentage_bp' => 430, 'rounding_rule' => 'ceil'],
                'USD' => ['percentage_bp' => 630, 'rounding_rule' => 'ceil'],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $mxn = FeeAmortizationConfig::query()->where('moneda_codigo', 'MXN')->firstOrFail();
        $usd = FeeAmortizationConfig::query()->where('moneda_codigo', 'USD')->firstOrFail();

        $this->assertSame(430, $mxn->percentage_bp);
        $this->assertSame(630, $usd->percentage_bp);
        $this->assertSame($admin->id, $mxn->updated_by);

        $this->assertSame(2, PriceHistory::query()->where('entity_type', 'fee_amortization')->count());
        $this->assertDatabaseHas('price_history', [
            'entity_type' => 'fee_amortization',
            'moneda_codigo' => 'USD',
            'old_value' => 0,
            'new_value' => 630,
            'changed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_log', [
            'action' => 'amortization.updated',
            'entity_type' => 'fee_amortization',
        ]);

        $this->assertSame(156740, TourCatalog::startingPrice($tour, 'MXN'));
        $this->assertSame(9072, TourCatalog::startingPrice($tour, 'USD'));
    }

    public function test_basis_points_must_be_an_integer_below_10000(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(AmortizationSettings::class)
            ->fillForm([
                'MXN' => ['percentage_bp' => 10000, 'rounding_rule' => 'ceil'],
            ])
            ->call('save')
            ->assertHasErrors(['data.MXN.percentage_bp']);

        $this->assertSame(0, (int) FeeAmortizationConfig::query()
            ->where('moneda_codigo', 'MXN')
            ->value('percentage_bp'));
    }

    public function test_boundary_values_zero_and_9999_are_accepted(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(AmortizationSettings::class)
            ->fillForm([
                'MXN' => ['percentage_bp' => 0, 'rounding_rule' => 'floor'],
                'USD' => ['percentage_bp' => 9999, 'rounding_rule' => 'round'],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(0, (int) FeeAmortizationConfig::query()
            ->where('moneda_codigo', 'MXN')
            ->value('percentage_bp'));
        $this->assertSame(9999, (int) FeeAmortizationConfig::query()
            ->where('moneda_codigo', 'USD')
            ->value('percentage_bp'));
    }

    public function test_confirmation_shows_the_effect_on_the_currency(): void
    {
        $admin = $this->admin();

        $component = Livewire::actingAs($admin)
            ->test(AmortizationSettings::class)
            ->fillForm([
                'USD' => ['percentage_bp' => 120, 'rounding_rule' => 'ceil'],
            ]);

        $component->assertActionExists(
            'saveAmortization',
            fn (Action $action): bool => $action->isConfirmationRequired(),
        );

        $component->mountAction('saveAmortization');

        $action = $component->instance()->getMountedAction();
        $this->assertTrue($action->isConfirmationRequired());
        $description = (string) $action->getModalDescription();

        $this->assertStringContainsString('1.20', $description);
        $this->assertStringContainsString('USD', $description);
    }
}

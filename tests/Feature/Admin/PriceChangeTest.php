<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Tours\Pages\ManageTourPrices;
use App\Models\CategoryPrice;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\TourCatalog;
use Filament\Actions\Action;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class PriceChangeTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_admin_price_change_writes_history_and_audit_and_invalidates_the_from_price_cache(): void
    {
        $admin = $this->admin();
        $tour = $this->tour();
        $adult = $this->adult($tour);

        Cache::put("site:tour:{$tour->id}:from:MXN", 999999, now()->addMinutes(5));
        Cache::put("site:tour:{$tour->id}:from:USD", 999999, now()->addMinutes(5));

        Livewire::actingAs($admin)
            ->test(ManageTourPrices::class, ['record' => $tour->getRouteKey()])
            ->fillForm([
                'prices' => [
                    $adult->id => ['MXN' => 2000, 'USD' => 120],
                ],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(200000, (int) CategoryPrice::query()
            ->where('participant_category_id', $adult->id)
            ->where('moneda_codigo', 'MXN')
            ->value('base_price'));

        $this->assertSame(12000, (int) CategoryPrice::query()
            ->where('participant_category_id', $adult->id)
            ->where('moneda_codigo', 'USD')
            ->value('base_price'));

        $this->assertDatabaseHas('price_history', [
            'entity_type' => 'category_price',
            'moneda_codigo' => 'MXN',
            'old_value' => 150000,
            'new_value' => 200000,
            'changed_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('audit_log', [
            'action' => 'price.category.updated',
            'entity_type' => 'category_price',
            'actor_id' => $admin->id,
        ]);

        $this->assertSame(200000, TourCatalog::startingPrice($tour, 'MXN'));
        $this->assertSame(12000, TourCatalog::startingPrice($tour, 'USD'));
    }

    public function test_staff_cannot_save_prices_or_open_the_price_page(): void
    {
        $staff = $this->staff();
        $tour = $this->tour();
        $adult = $this->adult($tour);

        $this->assertFalse(Gate::forUser($staff)->allows('updatePrices', $tour));

        $this->actingAs($staff)
            ->get("/admin/tours/{$tour->id}/prices")
            ->assertForbidden();

        $this->assertSame(150000, (int) CategoryPrice::query()
            ->where('participant_category_id', $adult->id)
            ->where('moneda_codigo', 'MXN')
            ->value('base_price'));
    }

    public function test_the_confirmation_mentions_new_bookings_only(): void
    {
        $admin = $this->admin();
        $tour = $this->tour();

        $component = Livewire::actingAs($admin)
            ->test(ManageTourPrices::class, ['record' => $tour->getRouteKey()]);

        $component->assertActionExists(
            'savePrices',
            fn (Action $action): bool => $action->isConfirmationRequired(),
        );

        $component->mountAction('savePrices');

        $action = $component->instance()->getMountedAction();
        $this->assertTrue($action->isConfirmationRequired());
        $this->assertSame(__('admin.prices.confirmation'), $action->getModalDescription());
        $this->assertStringContainsString('reservas nuevas', __('admin.prices.confirmation'));
    }

    private function adult(Tour $tour): ParticipantCategory
    {
        return $tour->categories()->where('is_reference_from', true)->firstOrFail();
    }
}

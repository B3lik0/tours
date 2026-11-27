<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\RelationManagers\DeparturesRelationManager;
use App\Models\DeparturePrice;
use App\Models\PriceHistory;
use App\Services\TourCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class DeparturePriceTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_admin_can_override_a_departure_price_with_history_and_cache_invalidation(): void
    {
        $admin = $this->admin();
        $tour = $this->tour('chichen-itza-clasico');
        $departure = $tour->departures()->orderBy('starts_at')->firstOrFail();
        $adult = $tour->categories()->where('is_reference_from', true)->firstOrFail();

        Cache::put("site:tour:{$tour->id}:from:MXN", 999999, now()->addMinutes(5));

        Livewire::actingAs($admin)
            ->test(DeparturesRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ])
            ->callTableAction('departurePrices', $departure, data: [
                'prices' => [
                    $adult->id => ['MXN' => 1400, 'USD' => 90],
                ],
            ]);

        $this->assertSame(140000, (int) DeparturePrice::query()
            ->where('departure_id', $departure->id)
            ->where('participant_category_id', $adult->id)
            ->where('moneda_codigo', 'MXN')
            ->value('base_price'));

        $this->assertSame(2, PriceHistory::query()->where('entity_type', 'departure_price')->count());
        $this->assertDatabaseHas('audit_log', [
            'action' => 'price.departure.updated',
            'entity_type' => 'departure_price',
            'entity_id' => $departure->id,
        ]);

        $this->assertSame(140000, TourCatalog::startingPrice($tour, 'MXN'));
    }

    public function test_staff_cannot_see_or_call_the_departure_price_override(): void
    {
        $staff = $this->staff();
        $tour = $this->tour('chichen-itza-clasico');
        $departure = $tour->departures()->orderBy('starts_at')->firstOrFail();

        Livewire::actingAs($staff)
            ->test(DeparturesRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ])
            ->assertTableActionHidden('departurePrices', $departure);

        $this->assertSame(0, DeparturePrice::query()->where('departure_id', $departure->id)->count());
    }
}

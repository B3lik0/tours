<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\RelationManagers\DeparturesRelationManager;
use App\Models\AuditLog;
use App\Models\CapacityHold;
use App\Models\Departure;
use App\Models\Tour;
use App\Services\Availability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\Feature\Site\Concerns\CreatesOrders;
use Tests\TestCase;

class DepartureCapacityTest extends TestCase
{
    use AdminTestHelpers;
    use CreatesOrders;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_capacity_cannot_be_reduced_below_confirmed_and_held_people(): void
    {
        $staff = $this->staff();
        $tour = $this->tour('isla-mujeres-catamaran');
        $departure = $this->firstDeparture($tour);

        $order = $this->createOrder();
        $item = $this->createOrderItem($order, $departure);
        $this->createLine($item, $tour->categories()->where('is_reference_from', true)->firstOrFail(), 12);

        CapacityHold::create([
            'departure_id' => $departure->id,
            'order_id' => $order->id,
            'people' => 3,
            'expires_at' => now()->addMinutes(35),
        ]);

        $this->assertSame(5, Availability::remaining($departure));

        Livewire::actingAs($staff)
            ->test(DeparturesRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ])
            ->callTableAction('edit', $departure, data: ['capacity' => 14])
            ->assertHasErrors(['capacity']);

        $this->assertSame(20, $departure->fresh()->capacity);
    }

    public function test_capacity_above_used_capacity_is_allowed_and_audited(): void
    {
        $staff = $this->staff();
        $tour = $this->tour('isla-mujeres-catamaran');
        $departure = $this->firstDeparture($tour);

        $order = $this->createOrder();
        $item = $this->createOrderItem($order, $departure);
        $this->createLine($item, $tour->categories()->where('is_reference_from', true)->firstOrFail(), 12);

        Livewire::actingAs($staff)
            ->test(DeparturesRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ])
            ->callTableAction('edit', $departure, data: ['capacity' => 16]);

        $this->assertSame(16, $departure->fresh()->capacity);

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'departure.updated')
                ->where('entity_type', 'departure')
                ->where('entity_id', $departure->id)
                ->exists()
        );
    }

    public function test_staff_can_close_and_open_a_departure(): void
    {
        $staff = $this->staff();
        $tour = $this->tour('chichen-itza-clasico');
        $departure = $this->firstDeparture($tour);

        $component = Livewire::actingAs($staff)
            ->test(DeparturesRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ]);

        $component->callTableAction('close', $departure);
        $this->assertSame('cerrada', $departure->fresh()->estado_codigo);

        $component->callTableAction('open', $departure);
        $this->assertSame('abierta', $departure->fresh()->estado_codigo);
    }

    private function firstDeparture(Tour $tour): Departure
    {
        return $tour->departures()->orderBy('starts_at')->firstOrFail();
    }
}

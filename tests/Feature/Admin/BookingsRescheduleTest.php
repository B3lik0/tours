<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\OrderItemsRelationManager;
use App\Models\AuditLog;
use App\Models\Departure;
use App\Models\DeparturePrice;
use App\Services\Availability;
use App\Services\Orders\RescheduleException;
use App\Services\Orders\RescheduleService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\Feature\Admin\Concerns\BuildsBookings;
use Tests\TestCase;

class BookingsRescheduleTest extends TestCase
{
    use AdminTestHelpers;
    use BuildsBookings;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_staff_can_reschedule_an_item_through_the_action(): void
    {
        $fixture = $this->bookingFixture();
        $order = $fixture['order'];
        $item = $fixture['item'];
        $destination = $this->bookingDeparture($this->bookingTour(), 1);
        $oldRemaining = Availability::remaining($fixture['departure']);
        $newRemaining = Availability::remaining($destination);

        Livewire::actingAs($this->staff())
            ->test(OrderItemsRelationManager::class, [
                'ownerRecord' => $order,
                'pageClass' => ViewOrder::class,
            ])
            ->callTableAction('reschedule', $item, data: [
                'departure_id' => $destination->id,
            ]);

        $this->assertSame($destination->id, $item->fresh()->departure_id);
        $this->assertSame((int) $item->subtotal, (int) $item->fresh()->subtotal);
        $this->assertGreaterThan($oldRemaining, Availability::remaining($fixture['departure']));
        $this->assertLessThan($newRemaining, Availability::remaining($destination));
        $this->assertTrue($this->hasAudit($order, 'order.item.rescheduled'));
    }

    public function test_admin_can_reschedule_through_the_service(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $destination = $this->bookingDeparture($this->bookingTour(), 2);

        $result = app(RescheduleService::class)->reschedule($fixture['item'], $destination->id);

        $this->assertSame($destination->id, $result->id);
        $this->assertSame($destination->id, $fixture['item']->fresh()->departure_id);
    }

    public function test_a_destination_with_a_different_total_is_blocked_and_nothing_changes(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $destination = $this->bookingDeparture($this->bookingTour(), 1);
        $line = $fixture['item']->lines()->firstOrFail();

        DeparturePrice::query()->create([
            'departure_id' => $destination->id,
            'participant_category_id' => $fixture['category']->id,
            'moneda_codigo' => $fixture['order']->moneda_codigo,
            'base_price' => (int) $line->public_price + 10000,
        ]);

        $this->assertBlocked($fixture['item'], $destination->id, 'price_mismatch');
    }

    public function test_a_destination_of_another_tour_is_blocked(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $destination = $this->bookingDeparture($this->bookingTour('isla-mujeres-catamaran'), 1);

        $this->assertBlocked($fixture['item'], $destination->id, 'other_tour');
    }

    public function test_a_closed_destination_is_blocked(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $destination = $this->customDeparture($fixture['departure']->tour_id, now()->addDays(5), estado: 'cerrada');

        $this->assertBlocked($fixture['item'], $destination->id, 'departure_closed');
    }

    public function test_a_past_destination_is_blocked(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $destination = $this->customDeparture($fixture['departure']->tour_id, now()->subHour());

        $this->assertBlocked($fixture['item'], $destination->id, 'departure_past');
    }

    public function test_a_destination_without_capacity_is_blocked(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $destination = $this->customDeparture($fixture['departure']->tour_id, now()->addDays(5), capacity: 0);

        $this->assertBlocked($fixture['item'], $destination->id, 'capacity');
    }

    public function test_an_item_that_is_not_confirmed_cannot_be_rescheduled(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture(itemState: 'cancelado');
        $destination = $this->bookingDeparture($this->bookingTour(), 1);

        $this->assertBlocked($fixture['item'], $destination->id, 'item_not_reschedulable');
    }

    public function test_the_same_departure_is_blocked(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();

        $this->assertBlocked($fixture['item'], $fixture['departure']->id, 'same_departure');
    }

    public function test_an_order_that_is_not_confirmed_cannot_be_rescheduled(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture(orderState: 'cancelada');
        $destination = $this->bookingDeparture($this->bookingTour(), 1);

        $this->assertBlocked($fixture['item'], $destination->id, 'order_not_reschedulable');
    }

    public function test_staff_and_admin_may_reschedule_but_customers_may_not(): void
    {
        $fixture = $this->bookingFixture();
        $destination = $this->bookingDeparture($this->bookingTour(), 1);
        $service = app(RescheduleService::class);

        $this->actingAs($this->staff());
        $service->reschedule($fixture['item'], $destination->id);

        $this->assertSame($destination->id, $fixture['item']->fresh()->departure_id);

        $this->flushSession();
        $this->actingAs($this->customer());

        $second = $this->bookingFixture();
        $secondDestination = $this->bookingDeparture($this->bookingTour(), 2);

        try {
            $service->reschedule($second['item'], $secondDestination->id);
            $this->fail('A customer should not be allowed to reschedule.');
        } catch (AuthorizationException) {
            $this->assertSame($second['departure']->id, $second['item']->fresh()->departure_id);
        }
    }

    public function test_a_customer_cannot_see_the_reschedule_action(): void
    {
        $fixture = $this->bookingFixture();

        Livewire::actingAs($this->customer())
            ->test(OrderItemsRelationManager::class, [
                'ownerRecord' => $fixture['order'],
                'pageClass' => ViewOrder::class,
            ])
            ->assertTableActionHidden('reschedule', $fixture['item']);
    }

    private function assertBlocked(\App\Models\OrderItem $item, int $destinationId, string $expectedMessageKey): void
    {
        $originalDeparture = $item->departure_id;

        try {
            app(RescheduleService::class)->reschedule($item, $destinationId);
            $this->fail('The reschedule should have been blocked.');
        } catch (RescheduleException $exception) {
            $this->assertNotSame('', $exception->getMessage());

            if ($expectedMessageKey === 'price_mismatch') {
                $this->assertStringContainsString('3,200.00 MXN', $exception->getMessage());
            }
        }

        $this->assertSame($originalDeparture, $item->fresh()->departure_id);
        $this->assertFalse($this->hasAudit($item->order, 'order.item.rescheduled'));
    }

    private function customDeparture(
        int $tourId,
        \DateTimeInterface $startsAt,
        int $capacity = 20,
        string $estado = 'abierta',
    ): Departure {
        return Departure::query()->create([
            'tour_id' => $tourId,
            'starts_at' => $startsAt,
            'capacity' => $capacity,
            'estado_codigo' => $estado,
        ]);
    }

    private function hasAudit(\App\Models\Order $order, string $action): bool
    {
        return AuditLog::query()
            ->where('action', $action)
            ->where('entity_type', 'order')
            ->where('entity_id', $order->id)
            ->exists();
    }
}

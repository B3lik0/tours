<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\OrderItemsRelationManager;
use App\Models\AuditLog;
use App\Models\Departure;
use App\Models\Order;
use App\Models\Refund;
use App\Services\Availability;
use App\Services\Orders\CancellationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\Feature\Admin\Concerns\BuildsBookings;
use Tests\TestCase;

class BookingsCancellationTest extends TestCase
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

    public function test_cancelling_outside_the_window_refunds_the_full_item_and_cancels_the_order(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $order = $fixture['order'];
        $item = $fixture['item'];

        $remainingBefore = Availability::remaining($fixture['departure']);

        Livewire::actingAs($this->admin())
            ->test(OrderItemsRelationManager::class, [
                'ownerRecord' => $order,
                'pageClass' => ViewOrder::class,
            ])
            ->callTableAction('cancel', $item, data: [
                'operator_initiated' => false,
                'amount' => $item->subtotal,
                'reason' => 'Customer cancellation',
                'request_token' => 'cancel-outside-window',
            ]);

        $this->assertSame('cancelado', $item->fresh()->estado_codigo);
        $this->assertSame('cancelada', $order->fresh()->estado_codigo);

        $refund = Refund::query()->sole();
        $this->assertSame('completado', $refund->estado_codigo);
        $this->assertSame((int) $item->subtotal, (int) $refund->amount);
        $this->assertTrue($this->hasAudit($order, 'order.item.cancelled'));

        $this->assertGreaterThan($remainingBefore, Availability::remaining($fixture['departure']));
    }

    public function test_inside_the_window_the_admin_chooses_a_partial_amount(): void
    {
        $this->actingAs($this->admin());

        [$order, $item] = $this->lastMinuteBooking();

        app(CancellationService::class)->cancel($item, false, 50000, 'Late cancellation', 'cancel-inside-window');

        $this->assertSame('cancelado', $item->fresh()->estado_codigo);
        $this->assertSame(50000, (int) Refund::query()->sole()->amount);
        $this->assertSame('cancelada', $order->fresh()->estado_codigo);
    }

    public function test_an_operator_cancellation_always_refunds_the_full_subtotal(): void
    {
        $this->actingAs($this->admin());

        [$order, $item] = $this->lastMinuteBooking();

        app(CancellationService::class)->cancel($item, true, 0, 'Weather', 'cancel-operator');

        $refund = Refund::query()->sole();

        $this->assertSame('completado', $refund->estado_codigo);
        $this->assertSame((int) $item->subtotal, (int) $refund->amount);
        $this->assertSame('cancelada', $order->fresh()->estado_codigo);
    }

    public function test_the_order_only_becomes_cancelled_when_every_item_is_cancelled(): void
    {
        $this->actingAs($this->admin());

        $tour = $this->bookingTour();
        $category = $this->bookingCategory($tour);
        $firstDeparture = $this->bookingDeparture($tour, 0);
        $secondDeparture = $this->bookingDeparture($tour, 1);

        $order = $this->makeBookingOrder();
        $firstItem = $this->addBookingItem($order, $firstDeparture, $category, 1);
        $secondItem = $this->addBookingItem($order, $secondDeparture, $category, 1);
        $this->addBookingPayment($order);
        $service = app(CancellationService::class);

        $service->cancel($firstItem, true, null, 'Operator', 'cancel-first-item');

        $this->assertSame('confirmada', $order->fresh()->estado_codigo);

        $service->cancel($secondItem, true, null, 'Operator', 'cancel-second-item');

        $this->assertSame('cancelada', $order->fresh()->estado_codigo);
        $this->assertSame(2, Refund::query()->count());
    }

    public function test_cancelling_frees_capacity(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture(quantity: 3);
        $departure = $fixture['departure'];
        $remainingBefore = Availability::remaining($departure);

        app(CancellationService::class)->cancel($fixture['item'], true, null, 'Operator', 'cancel-capacity');

        $this->assertSame($remainingBefore + 3, Availability::remaining($departure));
    }

    public function test_an_already_cancelled_item_cannot_be_cancelled_twice(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $service = app(CancellationService::class);

        $service->cancel($fixture['item'], true, null, 'Operator', 'cancel-once');

        try {
            $service->cancel($fixture['item']->fresh(), true, null, 'Operator', 'cancel-twice');
            $this->fail('The second cancellation should have been rejected.');
        } catch (\App\Services\Orders\CancellationException) {
            $this->assertTrue(true);
        }

        $this->assertSame(1, Refund::query()->count());
    }

    public function test_a_policy_only_cancellation_without_an_admin_amount_refunds_nothing_inside_the_window(): void
    {
        [$order, $item] = $this->lastMinuteBooking();

        $result = app(CancellationService::class)
            ->cancelWithPolicy($item, false, null, 'Customer self-service', 'self-service-token');

        $this->assertNull($result->refund);
        $this->assertSame(0, Refund::query()->count());
        $this->assertSame('cancelado', $item->fresh()->estado_codigo);
        $this->assertSame('cancelada', $order->fresh()->estado_codigo);
    }

    public function test_staff_cannot_cancel_items_or_see_the_action(): void
    {
        $fixture = $this->bookingFixture();
        $staff = $this->staff();

        Livewire::actingAs($staff)
            ->test(OrderItemsRelationManager::class, [
                'ownerRecord' => $fixture['order'],
                'pageClass' => ViewOrder::class,
            ])
            ->assertTableActionHidden('cancel', $fixture['item']);

        $this->actingAs($staff);

        try {
            app(CancellationService::class)->cancel($fixture['item'], false, 0, 'Nope', 'staff-cancel');
            $this->fail('The cancellation service should have rejected the staff user.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $this->assertSame('confirmado', $fixture['item']->fresh()->estado_codigo);
        $this->assertSame(0, Refund::query()->count());
    }

    /**
     * @return array{0: Order, 1: \App\Models\OrderItem}
     */
    private function lastMinuteBooking(): array
    {
        $tour = $this->bookingTour();
        $category = $this->bookingCategory($tour);

        $departure = Departure::query()->create([
            'tour_id' => $tour->id,
            'starts_at' => now()->addHours(2),
            'capacity' => 20,
            'estado_codigo' => 'abierta',
        ]);

        $order = $this->makeBookingOrder();
        $item = $this->addBookingItem($order, $departure, $category, 2);
        $this->addBookingPayment($order);

        return [$order->refresh(), $item->refresh()];
    }

    private function hasAudit(Order $order, string $action): bool
    {
        return AuditLog::query()
            ->where('action', $action)
            ->where('entity_type', 'order')
            ->where('entity_id', $order->id)
            ->exists();
    }
}

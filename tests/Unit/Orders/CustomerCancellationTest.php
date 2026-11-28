<?php

namespace Tests\Unit\Orders;

use App\Models\Departure;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Orders\CustomerCancellation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Admin\Concerns\BuildsBookings;
use Tests\TestCase;

class CustomerCancellationTest extends TestCase
{
    use BuildsBookings;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_the_owner_is_eligible_outside_the_window_and_refunds_the_subtotal(): void
    {
        $owner = User::factory()->create();

        [$order, $item] = $this->booking($owner);

        $result = app(CustomerCancellation::class)->eligibility($item, $owner);

        $this->assertSame(CustomerCancellation::ELIGIBLE, $result->reason);
        $this->assertTrue($result->isEligible());
        $this->assertSame((int) $item->subtotal, $result->refundAmount);
        $this->assertSame(300000, $result->refundAmount);
        $this->assertSame('confirmada', $order->estado_codigo);
    }

    public function test_another_customer_is_not_the_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        [, $item] = $this->booking($owner);

        $result = app(CustomerCancellation::class)->eligibility($item, $other);

        $this->assertSame(CustomerCancellation::NOT_OWNER, $result->reason);
        $this->assertSame(0, $result->refundAmount);
    }

    public function test_an_order_that_is_not_confirmed_is_not_cancellable(): void
    {
        $owner = User::factory()->create();

        [, $item] = $this->booking($owner, ['orderState' => 'cancelada']);

        $result = app(CustomerCancellation::class)->eligibility($item, $owner);

        $this->assertSame(CustomerCancellation::ORDER_NOT_CANCELLABLE, $result->reason);
    }

    public function test_an_item_that_is_not_confirmed_is_not_cancellable(): void
    {
        $owner = User::factory()->create();

        [, $item] = $this->booking($owner, ['itemState' => 'cancelado']);

        $result = app(CustomerCancellation::class)->eligibility($item, $owner);

        $this->assertSame(CustomerCancellation::ITEM_NOT_CANCELLABLE, $result->reason);
    }

    public function test_a_departure_that_already_started_cannot_be_cancelled(): void
    {
        $owner = User::factory()->create();

        [, $item] = $this->booking($owner, [
            'departure' => $this->departureStartingAt(now()->subHour()),
        ]);

        $result = app(CustomerCancellation::class)->eligibility($item, $owner);

        $this->assertSame(CustomerCancellation::DEPARTED, $result->reason);
    }

    public function test_inside_the_window_the_customer_is_not_eligible(): void
    {
        $owner = User::factory()->create();

        [, $item] = $this->booking($owner, [
            'departure' => $this->departureStartingAt(now()->addHours(2)),
        ]);

        $result = app(CustomerCancellation::class)->eligibility($item, $owner);

        $this->assertSame(CustomerCancellation::WITHIN_WINDOW, $result->reason);
        $this->assertSame(0, $result->refundAmount);
    }

    public function test_exactly_on_the_window_boundary_is_still_inside_the_window(): void
    {
        $this->travelTo(now()->startOfSecond());

        $owner = User::factory()->create();

        [, $item] = $this->booking($owner, [
            'departure' => $this->departureStartingAt(now()->addHours(24)),
        ]);

        $result = app(CustomerCancellation::class)->eligibility($item, $owner);

        $this->assertSame(CustomerCancellation::WITHIN_WINDOW, $result->reason);
    }

    public function test_a_booking_without_a_paid_payment_is_not_eligible(): void
    {
        $owner = User::factory()->create();

        [, $item] = $this->booking($owner, ['payment' => false]);

        $result = app(CustomerCancellation::class)->eligibility($item, $owner);

        $this->assertSame(CustomerCancellation::NO_PAYMENT, $result->reason);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{0: Order, 1: OrderItem}
     */
    private function booking(User $owner, array $options = []): array
    {
        $tour = $this->bookingTour();
        $departure = $options['departure'] ?? $this->bookingDeparture($tour);

        $order = $this->makeBookingOrder([
            'user_id' => $owner->id,
            'contact_name' => $owner->name,
            'contact_email' => $owner->email,
            'estado_codigo' => $options['orderState'] ?? 'confirmada',
        ]);

        $item = $this->addBookingItem(
            $order,
            $departure,
            $this->bookingCategory($tour),
            2,
            $options['itemState'] ?? 'confirmado',
        );

        if ($options['payment'] ?? true) {
            $this->addBookingPayment($order);
        }

        return [$order->refresh(), $item->refresh()];
    }

    private function departureStartingAt(\DateTimeInterface $startsAt): Departure
    {
        return Departure::query()->create([
            'tour_id' => $this->bookingTour()->id,
            'starts_at' => $startsAt,
            'capacity' => 20,
            'estado_codigo' => 'abierta',
        ]);
    }
}

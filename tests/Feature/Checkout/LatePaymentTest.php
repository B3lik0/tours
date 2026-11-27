<?php

namespace Tests\Feature\Checkout;

use App\Events\OrderConfirmed;
use App\Events\OrderPaidWithoutCapacity;
use App\Models\CapacityHold;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\Availability;
use App\Services\Checkout\OrderConfirmation;
use App\Services\Stripe\StripeSession;
use Illuminate\Support\Facades\Event;

class LatePaymentTest extends CheckoutTestCase
{
    public function test_a_late_payment_with_capacity_re_reserves_and_confirms(): void
    {
        Event::fake([OrderConfirmed::class]);

        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $departure->update(['capacity' => 1]);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->expireHolds($start->order);
        $this->stripe->markSessionPaid($start->order->stripe_session_id);

        $this->webhook($this->completedEvent($start->order->stripe_session_id, 'evt_late_with_capacity'))
            ->assertOk();

        $order = $start->order->fresh(['items', 'payments', 'holds']);

        $this->assertSame('confirmada', $order->estado_codigo);
        $this->assertSame('confirmado', $order->items->first()->estado_codigo);
        $this->assertCount(1, $order->payments);
        $this->assertCount(0, $order->holds);
        $this->assertSame(0, Availability::remaining($departure->fresh()));

        Event::assertDispatched(OrderConfirmed::class);
    }

    public function test_a_late_payment_without_capacity_is_refunded(): void
    {
        Event::fake([OrderPaidWithoutCapacity::class]);

        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->expireHolds($start->order);

        $sessionPayload = $this->stripe->markSessionPaid($start->order->stripe_session_id);
        $departure->update(['capacity' => 0]);

        $this->webhook($this->completedEvent($start->order->stripe_session_id, 'evt_late_without_capacity'))
            ->assertOk();

        $order = $start->order->fresh(['items', 'payments', 'holds']);
        $refund = Refund::query()->sole();
        $expectedKey = OrderConfirmation::lateRefundKeyFor($order, StripeSession::fromArray($sessionPayload));

        $this->assertSame('pagada_sin_cupo', $order->estado_codigo);
        $this->assertCount(0, $order->holds);
        $this->assertSame('cancelado', $order->items->first()->estado_codigo);
        $this->assertSame(150000, $refund->amount);
        $this->assertSame('MXN', $refund->moneda_codigo);
        $this->assertSame('completado', $refund->estado_codigo);
        $this->assertSame('re_test_1', $refund->stripe_refund_id);
        $this->assertSame($expectedKey, $refund->idempotency_key);

        $this->assertCount(1, $this->stripe->refunds);
        $this->assertSame($expectedKey, $this->stripe->refunds[0]['idempotency_key']);
        $this->assertSame('pi_test_1', $this->stripe->refunds[0]['payload']['payment_intent']);
        $this->assertSame(150000, $this->stripe->refunds[0]['payload']['amount']);

        Event::assertDispatched(
            OrderPaidWithoutCapacity::class,
            fn (OrderPaidWithoutCapacity $event) => $event->order->id === $order->id
        );
    }

    public function test_a_late_payment_replay_does_not_create_a_second_refund(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->expireHolds($start->order);
        $this->stripe->markSessionPaid($start->order->stripe_session_id);
        $departure->update(['capacity' => 0]);

        $this->webhook($this->completedEvent($start->order->stripe_session_id, 'evt_late_replay_1'))
            ->assertOk();
        $this->webhook($this->completedEvent($start->order->stripe_session_id, 'evt_late_replay_2'))
            ->assertOk();

        $this->assertSame('pagada_sin_cupo', $start->order->fresh()->estado_codigo);
        $this->assertSame(1, Refund::query()->count());
        $this->assertCount(1, $this->stripe->refunds);
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_a_failed_refund_stays_pending(): void
    {
        Event::fake([OrderPaidWithoutCapacity::class]);

        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->expireHolds($start->order);
        $this->stripe->markSessionPaid($start->order->stripe_session_id);
        $departure->update(['capacity' => 0]);
        $this->stripe->failRefund = true;

        $this->webhook($this->completedEvent($start->order->stripe_session_id, 'evt_late_failed_refund'))
            ->assertOk();

        $this->assertSame('pagada_sin_cupo', $start->order->fresh()->estado_codigo);
        $this->assertSame('pendiente', Refund::query()->sole()->estado_codigo);

        Event::assertDispatched(OrderPaidWithoutCapacity::class);
    }

    public function test_a_late_payment_after_the_order_was_expired_still_confirms_when_capacity_exists(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->expireHolds($start->order);

        $this->artisan('orders:expire')->assertSuccessful();
        $this->assertSame('expirada', $start->order->fresh()->estado_codigo);

        $this->stripe->markSessionPaid($start->order->stripe_session_id);

        $this->webhook($this->completedEvent($start->order->stripe_session_id, 'evt_late_after_expiry'))
            ->assertOk();

        $order = $start->order->fresh();

        $this->assertSame('confirmada', $order->estado_codigo);
        $this->assertSame(1, Payment::query()->count());
    }

    private function expireHolds(Order $order): void
    {
        CapacityHold::query()
            ->where('order_id', $order->id)
            ->update(['expires_at' => now()->subMinute()]);
    }
}

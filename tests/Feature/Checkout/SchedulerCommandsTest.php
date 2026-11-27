<?php

namespace Tests\Feature\Checkout;

use App\Models\CapacityHold;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Availability;

class SchedulerCommandsTest extends CheckoutTestCase
{
    public function test_orders_expire_expires_the_session_and_releases_the_holds(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 2]);

        $start = $this->startCheckout();
        $sessionId = (string) $start->order->stripe_session_id;

        $this->expireHolds($start->order);

        $this->artisan('orders:expire')->assertSuccessful();

        $order = $start->order->fresh();

        $this->assertSame('expirada', $order->estado_codigo);
        $this->assertSame(0, $order->holds()->count());
        $this->assertSame('cancelado', $order->items()->first()->estado_codigo);
        $this->assertContains($sessionId, $this->stripe->expiredSessions);
        $this->assertSame(20, Availability::remaining($departure->fresh()));

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertCount(1, $this->stripe->expiredSessions);
        $this->assertSame('expirada', $order->fresh()->estado_codigo);
    }

    public function test_orders_expire_leaves_orders_with_active_holds_alone(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame('pendiente', $start->order->fresh()->estado_codigo);
        $this->assertSame(1, $start->order->holds()->count());
        $this->assertSame([], $this->stripe->expiredSessions);
    }

    public function test_orders_expire_still_expires_the_order_when_stripe_fails(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->expireHolds($start->order);
        $this->stripe->failExpireSession = true;

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame('expirada', $start->order->fresh()->estado_codigo);
        $this->assertSame(0, $start->order->holds()->count());
    }

    public function test_stripe_reconcile_confirms_a_paid_pending_order(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $sessionId = (string) $start->order->stripe_session_id;

        $this->ageOrder($start->order);
        $this->stripe->markSessionPaid($sessionId);

        $this->artisan('stripe:reconcile')->assertSuccessful();

        $order = $start->order->fresh(['items', 'holds']);

        $this->assertSame('confirmada', $order->estado_codigo);
        $this->assertSame('confirmado', $order->items->first()->estado_codigo);
        $this->assertCount(0, $order->holds);
        $this->assertSame(1, Payment::query()->count());
        $this->assertContains($sessionId, $this->stripe->retrievedSessions);

        $this->artisan('stripe:reconcile')->assertSuccessful();

        $this->assertSame(1, Payment::query()->count());
        $this->assertCount(1, $this->stripe->retrievedSessions);
    }

    public function test_stripe_reconcile_expires_an_open_session_past_its_limit(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $sessionId = (string) $start->order->stripe_session_id;
        $this->ageOrder($start->order);

        $this->artisan('stripe:reconcile')->assertSuccessful();

        $order = $start->order->fresh();

        $this->assertSame('expirada', $order->estado_codigo);
        $this->assertSame(0, $order->holds()->count());
        $this->assertContains($sessionId, $this->stripe->expiredSessions);
    }

    public function test_stripe_reconcile_expires_an_order_whose_session_is_already_expired(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->ageOrder($start->order);
        $this->stripe->markSessionExpired((string) $start->order->stripe_session_id);

        $this->artisan('stripe:reconcile')->assertSuccessful();

        $this->assertSame('expirada', $start->order->fresh()->estado_codigo);
        $this->assertSame(0, $start->order->holds()->count());
        $this->assertSame([], $this->stripe->expiredSessions);
    }

    public function test_stripe_reconcile_ignores_recent_pending_orders(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->stripe->markSessionPaid((string) $start->order->stripe_session_id);

        $this->artisan('stripe:reconcile')->assertSuccessful();

        $this->assertSame('pendiente', $start->order->fresh()->estado_codigo);
        $this->assertSame([], $this->stripe->retrievedSessions);
    }

    private function expireHolds(Order $order): void
    {
        CapacityHold::query()
            ->where('order_id', $order->id)
            ->update(['expires_at' => now()->subMinute()]);
    }

    private function ageOrder(Order $order): void
    {
        Order::query()
            ->whereKey($order->id)
            ->update(['created_at' => now()->subMinutes(32)]);
    }
}

<?php

namespace Tests\Feature\Checkout;

use App\Events\OrderConfirmed;
use App\Models\CapacityHold;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Event;

class CommandsTest extends CheckoutTestCase
{
    public function test_orders_expire_expires_pending_orders_and_releases_holds(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $sessionId = (string) $start->order->stripe_session_id;

        CapacityHold::query()
            ->where('order_id', $start->order->id)
            ->update(['expires_at' => now()->subMinute()]);

        $this->artisan('orders:expire')
            ->expectsOutputToContain('Expired 1 order(s).')
            ->assertSuccessful();

        $order = $start->order->fresh();

        $this->assertSame('expirada', $order->estado_codigo);
        $this->assertSame(0, $order->holds()->count());
        $this->assertSame('cancelado', $order->items()->first()->estado_codigo);
        $this->assertContains($sessionId, $this->stripe->expiredSessions);

        $this->artisan('orders:expire')
            ->expectsOutputToContain('Expired 0 order(s).')
            ->assertSuccessful();

        $this->assertCount(1, $this->stripe->expiredSessions);
    }

    public function test_orders_expire_leaves_confirmed_orders_untouched(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->stripe->markSessionPaid($start->order->stripe_session_id);
        $this->webhook($this->completedEvent($start->order->stripe_session_id))->assertOk();

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame('confirmada', $start->order->fresh()->estado_codigo);
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_stripe_reconcile_confirms_a_paid_session(): void
    {
        Event::fake([OrderConfirmed::class]);

        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->backdate($start->order);
        $this->stripe->markSessionPaid($start->order->stripe_session_id);

        $this->artisan('stripe:reconcile')
            ->expectsOutputToContain('1 confirmed')
            ->assertSuccessful();

        $this->assertSame('confirmada', $start->order->fresh()->estado_codigo);
        $this->assertSame(1, Payment::query()->count());
        Event::assertDispatched(OrderConfirmed::class);
    }

    public function test_stripe_reconcile_expires_an_expired_session(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->backdate($start->order);
        $this->stripe->markSessionExpired($start->order->stripe_session_id);

        $this->artisan('stripe:reconcile')
            ->expectsOutputToContain('1 expired')
            ->assertSuccessful();

        $order = $start->order->fresh();

        $this->assertSame('expirada', $order->estado_codigo);
        $this->assertSame(0, $order->holds()->count());
        $this->assertCount(0, $this->stripe->expiredSessions);
    }

    public function test_stripe_reconcile_expires_an_open_session_past_the_limit(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $sessionId = (string) $start->order->stripe_session_id;
        $this->backdate($start->order);

        $this->artisan('stripe:reconcile')
            ->expectsOutputToContain('1 expired')
            ->assertSuccessful();

        $this->assertSame('expirada', $start->order->fresh()->estado_codigo);
        $this->assertContains($sessionId, $this->stripe->expiredSessions);
    }

    public function test_stripe_reconcile_ignores_recent_orders(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->stripe->markSessionPaid($start->order->stripe_session_id);

        $this->artisan('stripe:reconcile')
            ->expectsOutputToContain('0 confirmed, 0 expired')
            ->assertSuccessful();

        $this->assertSame('pendiente', $start->order->fresh()->estado_codigo);
    }

    public function test_stripe_reconcile_survives_a_retrieve_failure(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->backdate($start->order);
        $start->order->forceFill(['stripe_session_id' => 'cs_test_missing'])->save();

        $this->artisan('stripe:reconcile')->assertSuccessful();

        $this->assertSame('pendiente', $start->order->fresh()->estado_codigo);
    }

    private function backdate(Order $order): void
    {
        Order::query()
            ->whereKey($order->id)
            ->update(['created_at' => now()->subMinutes(32)]);
    }
}

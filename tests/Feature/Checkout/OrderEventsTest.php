<?php

namespace Tests\Feature\Checkout;

use App\Events\OrderConfirmed;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RuntimeException;

class OrderEventsTest extends CheckoutTestCase
{
    public function test_order_confirmed_is_dispatched_after_the_transaction_commits(): void
    {
        $seen = [];

        Event::listen(OrderConfirmed::class, function (OrderConfirmed $event) use (&$seen) {
            $seen = [
                'state' => DB::table('order')->where('id', $event->order->id)->value('estado_codigo'),
                'payments' => DB::table('payment')->where('order_id', $event->order->id)->count(),
                'holds' => DB::table('capacity_hold')->where('order_id', $event->order->id)->count(),
            ];
        });

        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->stripe->markSessionPaid($start->order->stripe_session_id);

        $this->webhook($this->completedEvent($start->order->stripe_session_id))->assertOk();

        $this->assertSame([
            'state' => 'confirmada',
            'payments' => 1,
            'holds' => 0,
        ], $seen);
    }

    public function test_listener_exceptions_do_not_break_the_webhook_response(): void
    {
        Event::listen(OrderConfirmed::class, function (): void {
            throw new RuntimeException('Listener boom');
        });

        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->stripe->markSessionPaid($start->order->stripe_session_id);

        $this->webhook($this->completedEvent($start->order->stripe_session_id))->assertOk();

        $this->assertSame('confirmada', $start->order->fresh()->estado_codigo);
        $this->assertSame(1, Order::query()->count());
    }
}

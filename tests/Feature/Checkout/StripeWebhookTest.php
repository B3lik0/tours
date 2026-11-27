<?php

namespace Tests\Feature\Checkout;

use App\Events\OrderConfirmed;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Refund;
use Illuminate\Support\Facades\Event;

class StripeWebhookTest extends CheckoutTestCase
{
    public function test_an_invalid_signature_returns_400_without_processing(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->stripe->markSessionPaid($start->order->stripe_session_id);

        $this->webhook($this->completedEvent($start->order->stripe_session_id), 't=1,v1=deadbeef')
            ->assertStatus(400);

        $this->assertSame('pendiente', $start->order->fresh()->estado_codigo);
        $this->assertSame(0, PaymentEvent::query()->count());
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_a_valid_completed_event_confirms_the_order(): void
    {
        Event::fake([OrderConfirmed::class]);

        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->stripe->markSessionPaid($start->order->stripe_session_id);

        $this->webhook($this->completedEvent($start->order->stripe_session_id))
            ->assertOk();

        $order = $start->order->fresh(['items', 'payments', 'holds']);

        $this->assertSame('confirmada', $order->estado_codigo);
        $this->assertSame('confirmado', $order->items->first()->estado_codigo);
        $this->assertCount(1, $order->payments);
        $this->assertSame('pagado', $order->payments->first()->estado_codigo);
        $this->assertSame(150000, $order->payments->first()->amount);
        $this->assertSame('MXN', $order->payments->first()->moneda_codigo);
        $this->assertSame('pi_test_1', $order->payments->first()->stripe_payment_intent_id);
        $this->assertCount(0, $order->holds);

        $event = PaymentEvent::query()->sole();
        $this->assertSame('evt_test_completed', $event->stripe_event_id);
        $this->assertNotNull($event->processed_at);

        Event::assertDispatched(
            OrderConfirmed::class,
            fn (OrderConfirmed $event) => $event->order->id === $order->id
        );
    }

    public function test_a_duplicate_event_is_a_no_op_and_keeps_a_single_payment(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->stripe->markSessionPaid($start->order->stripe_session_id);
        $event = $this->completedEvent($start->order->stripe_session_id);

        $this->webhook($event)->assertOk();
        $this->webhook($event)->assertOk();
        $this->webhook($event)->assertOk();

        $this->assertSame('confirmada', $start->order->fresh()->estado_codigo);
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(1, PaymentEvent::query()->count());
        $this->assertSame(1, PaymentEvent::query()->where('stripe_event_id', 'evt_test_completed')->count());
    }

    public function test_two_different_completed_events_for_the_same_session_leave_one_state(): void
    {
        $order = $this->startedOrder();
        $this->stripe->markSessionPaid((string) $order->stripe_session_id);

        $this->webhook($this->completedEvent($order->stripe_session_id, 'evt_concurrent_1'))->assertOk();
        $this->webhook($this->completedEvent($order->stripe_session_id, 'evt_concurrent_2'))->assertOk();

        $order->refresh();

        $this->assertSame('confirmada', $order->estado_codigo);
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(2, PaymentEvent::query()->count());
        $this->assertSame(0, $order->holds()->count());
    }

    public function test_a_wrong_amount_does_not_confirm_but_records_the_event(): void
    {
        $order = $this->startedOrder();
        $this->stripe->markSessionPaid($order->stripe_session_id, 149999);

        $this->webhook($this->completedEvent($order->stripe_session_id))->assertOk();

        $this->assertSame('pendiente', $order->fresh()->estado_codigo);
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(1, PaymentEvent::query()->count());
    }

    public function test_a_wrong_currency_does_not_confirm(): void
    {
        $order = $this->startedOrder();
        $this->stripe->markSessionPaid($order->stripe_session_id, null, 'usd');

        $this->webhook($this->completedEvent($order->stripe_session_id))->assertOk();

        $this->assertSame('pendiente', $order->fresh()->estado_codigo);
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(1, PaymentEvent::query()->count());
    }

    public function test_an_unpaid_session_does_not_confirm(): void
    {
        $order = $this->startedOrder();

        $this->webhook($this->completedEvent($order->stripe_session_id))->assertOk();

        $this->assertSame('pendiente', $order->fresh()->estado_codigo);
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(1, PaymentEvent::query()->count());
    }

    public function test_an_expired_event_releases_the_holds(): void
    {
        $order = $this->startedOrder();

        $this->webhook($this->expiredEvent($order->stripe_session_id))->assertOk();

        $order->refresh();

        $this->assertSame('expirada', $order->estado_codigo);
        $this->assertSame(0, $order->holds()->count());
        $this->assertSame('cancelado', $order->items()->first()->estado_codigo);
        $this->assertSame(1, PaymentEvent::query()->count());
    }

    public function test_refund_failed_marks_the_refund_as_failed(): void
    {
        $order = $this->startedOrder();
        $this->stripe->markSessionPaid($order->stripe_session_id);
        $this->webhook($this->completedEvent($order->stripe_session_id))->assertOk();

        $payment = Payment::query()->sole();

        $refund = Refund::query()->create([
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'amount' => 150000,
            'moneda_codigo' => 'MXN',
            'estado_codigo' => 'pendiente',
            'stripe_refund_id' => 're_test_manual',
            'idempotency_key' => 'manual-refund-key',
        ]);

        $this->webhook([
            'id' => 'evt_refund_failed',
            'type' => 'refund.failed',
            'data' => ['object' => [
                'id' => 're_test_manual',
                'object' => 'refund',
                'payment_intent' => $payment->stripe_payment_intent_id,
                'amount' => 150000,
                'currency' => 'mxn',
                'status' => 'failed',
            ]],
        ])->assertOk();

        $this->assertSame('fallido', $refund->fresh()->estado_codigo);
        $this->assertSame(2, PaymentEvent::query()->count());
    }

    public function test_an_event_for_an_unknown_order_is_recorded_and_ignored(): void
    {
        $this->webhook([
            'id' => 'evt_unknown_order',
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id' => 'cs_unknown',
                'object' => 'checkout.session',
                'status' => 'complete',
                'payment_status' => 'paid',
                'amount_total' => 1000,
                'currency' => 'mxn',
                'payment_intent' => 'pi_unknown',
                'metadata' => ['order_id' => '999999'],
            ]],
        ])->assertOk();

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, PaymentEvent::query()->count());
    }

    public function test_unhandled_event_types_are_ignored_with_200(): void
    {
        $this->webhook([
            'id' => 'evt_ignored',
            'type' => 'payment_intent.created',
            'data' => ['object' => ['id' => 'pi_test']],
        ])->assertOk();

        $this->assertSame(0, PaymentEvent::query()->count());
    }

    private function startedOrder(): Order
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        return $this->startCheckout()->order->fresh();
    }
}

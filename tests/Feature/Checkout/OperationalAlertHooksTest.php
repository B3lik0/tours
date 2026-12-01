<?php

namespace Tests\Feature\Checkout;

use App\Models\CapacityHold;
use App\Models\OperationalAlert as OperationalAlertRecord;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Refund;
use App\Services\Checkout\CheckoutException;
use App\Services\Orders\RefundException;
use App\Services\Orders\RefundService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Stripe\Exception\InvalidRequestException;
use Tests\Feature\Admin\Concerns\BuildsBookings;

class OperationalAlertHooksTest extends CheckoutTestCase
{
    use BuildsBookings;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_a_webhook_handler_exception_is_alerted_and_keeps_the_500_response(): void
    {
        $order = $this->startedOrder();
        $this->stripe->markSessionPaid($order->stripe_session_id);

        DB::listen(function (QueryExecuted $query): void {
            if (str_contains($query->sql, 'payment_event')) {
                throw new RuntimeException('Simulated webhook processing failure');
            }
        });

        $response = $this->webhook($this->completedEvent($order->stripe_session_id, 'evt_handler_fail'));

        $response->assertStatus(500)->assertSee('Webhook processing failed');

        $alert = OperationalAlertRecord::query()->where('code', 'webhook.handler_failed')->sole();
        $this->assertSame('error', $alert->severity);
        $this->assertSame('evt_handler_fail', $alert->context['event_id']);
        $this->assertSame('checkout.session.completed', $alert->context['event_type']);

        // Unchanged behavior: the failed delivery does not confirm anything.
        $this->assertSame('pendiente', $order->fresh()->estado_codigo);
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_an_amount_mismatch_is_alerted_and_keeps_the_order_pending(): void
    {
        $order = $this->startedOrder();
        $this->stripe->markSessionPaid($order->stripe_session_id, 149999);

        $this->webhook($this->completedEvent($order->stripe_session_id))->assertOk();

        $alert = OperationalAlertRecord::query()->where('code', 'webhook.amount_mismatch')->sole();

        $this->assertSame('error', $alert->severity);
        $this->assertSame($order->id, $alert->context['order_id']);
        $this->assertSame(149999, $alert->context['session_amount']);
        $this->assertSame(150000, $alert->context['order_amount']);

        // Unchanged behavior.
        $this->assertSame('pendiente', $order->fresh()->estado_codigo);
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(1, PaymentEvent::query()->count());
    }

    public function test_a_late_payment_without_capacity_is_a_critical_alert_and_is_still_refunded(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->expireHolds($start->order);
        $this->stripe->markSessionPaid($start->order->stripe_session_id);
        $departure->update(['capacity' => 0]);

        $this->webhook($this->completedEvent($start->order->stripe_session_id, 'evt_late_alert'))->assertOk();

        $order = $start->order->fresh();
        $refund = Refund::query()->sole();

        $this->assertSame('pagada_sin_cupo', $order->estado_codigo);
        $this->assertSame('completado', $refund->estado_codigo);
        $this->assertCount(1, $this->stripe->refunds);

        $alert = OperationalAlertRecord::query()->where('code', 'payment.paid_without_capacity')->sole();

        $this->assertSame('critical', $alert->severity);
        $this->assertSame($order->id, $alert->context['order_id']);
        $this->assertSame($refund->id, $alert->context['refund_id']);
        $this->assertSame('completado', $alert->context['refund_state']);
        $this->assertSame(150000, $alert->context['amount']);
    }

    public function test_the_refund_failed_webhook_is_alerted_and_still_marks_the_refund_failed(): void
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
            'stripe_refund_id' => 're_test_alert',
            'idempotency_key' => 'alert-refund-failed',
        ]);

        $this->webhook([
            'id' => 'evt_refund_failed_alert',
            'type' => 'refund.failed',
            'data' => ['object' => [
                'id' => 're_test_alert',
                'object' => 'refund',
                'payment_intent' => $payment->stripe_payment_intent_id,
                'amount' => 150000,
                'currency' => 'mxn',
                'status' => 'failed',
            ]],
        ])->assertOk();

        $this->assertSame('fallido', $refund->fresh()->estado_codigo);

        $alert = OperationalAlertRecord::query()->where('code', 'refund.failed')->sole();

        $this->assertSame('error', $alert->severity);
        $this->assertSame($refund->id, $alert->context['refund_id']);
        $this->assertSame('re_test_alert', $alert->context['stripe_refund_id']);
        $this->assertSame(2, PaymentEvent::query()->count());
    }

    public function test_a_definite_stripe_rejection_is_alerted_and_still_marks_the_refund_failed(): void
    {
        $refund = $this->pendingRefund();
        $this->stripe->refundException = InvalidRequestException::factory('Charge already refunded', 400);

        try {
            app(RefundService::class)->execute($refund);
            $this->fail('The refund should have been rejected.');
        } catch (RefundException) {
            // Expected.
        }

        $this->assertSame('fallido', $refund->fresh()->estado_codigo);

        $alert = OperationalAlertRecord::query()->where('code', 'refund.failed')->sole();

        $this->assertSame('error', $alert->severity);
        $this->assertSame($refund->id, $alert->context['refund_id']);
        $this->assertSame((int) $refund->amount, $alert->context['amount']);
    }

    public function test_an_unknown_refund_outcome_is_alerted_and_the_refund_stays_pending(): void
    {
        $refund = $this->pendingRefund();
        $this->stripe->failRefund = true;

        try {
            app(RefundService::class)->execute($refund);
            $this->fail('The unknown outcome should have been reported.');
        } catch (RefundException) {
            // Expected.
        }

        $this->assertSame('pendiente', $refund->fresh()->estado_codigo);

        $alert = OperationalAlertRecord::query()->where('code', 'refund.outcome_unknown')->sole();

        $this->assertSame('warning', $alert->severity);
        $this->assertSame($refund->id, $alert->context['refund_id']);
    }

    public function test_a_failed_checkout_session_is_alerted_and_still_releases_the_order(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);
        $this->stripe->failCreateSession = true;

        try {
            $this->startCheckout();
            $this->fail('The checkout should have failed.');
        } catch (CheckoutException $exception) {
            $this->assertStringContainsString(__('checkout.errors.stripe'), $exception->getMessage());
        }

        $order = Order::query()->sole();
        $this->assertSame('expirada', $order->estado_codigo);
        $this->assertNull($order->stripe_session_id);

        $alert = OperationalAlertRecord::query()->where('code', 'stripe.session_create_failed')->sole();

        $this->assertSame('error', $alert->severity);
        $this->assertSame($order->id, $alert->context['order_id']);
        $this->assertSame(RuntimeException::class, $alert->context['error']);
    }

    public function test_reconciliation_alerts_when_it_confirms_a_paid_pending_order(): void
    {
        $order = $this->startedOrder();

        Order::query()->whereKey($order->id)->update(['created_at' => now()->subMinutes(32)]);
        $this->stripe->markSessionPaid($order->stripe_session_id);

        $this->artisan('stripe:reconcile')->assertSuccessful();

        $this->assertSame('confirmada', $order->fresh()->estado_codigo);
        $this->assertSame(1, Payment::query()->count());

        $alert = OperationalAlertRecord::query()->where('code', 'reconcile.corrected_order')->sole();

        $this->assertSame('info', $alert->severity);
        $this->assertSame($order->id, $alert->context['order_id']);
        $this->assertSame($order->booking_code, $alert->context['booking_code']);
    }

    public function test_an_exhausted_confirmation_email_is_alerted(): void
    {
        $fixture = $this->bookingFixture();
        $order = $fixture['order'];

        Order::query()->whereKey($order->id)->update([
            'confirmation_email_attempts' => 5,
            'confirmation_email_last_attempt_at' => now()->subMinutes(10),
        ]);

        $this->artisan('orders:send-emails')->assertSuccessful();

        $alert = OperationalAlertRecord::query()->where('code', 'email.confirmation_exhausted')->sole();

        $this->assertSame('warning', $alert->severity);
        $this->assertSame($order->id, $alert->context['order_id']);
    }

    public function test_an_invalid_webhook_signature_is_not_alerted_or_emailed(): void
    {
        $order = $this->startedOrder();
        $this->stripe->markSessionPaid($order->stripe_session_id);

        $this->webhook($this->completedEvent($order->stripe_session_id), 't=1,v1=deadbeef')
            ->assertStatus(400);

        $this->assertSame(0, OperationalAlertRecord::query()->count());
        Mail::assertNothingSent();
        $this->assertSame('pendiente', $order->fresh()->estado_codigo);
    }

    private function startedOrder(): Order
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        return $this->startCheckout()->order->fresh();
    }

    private function expireHolds(Order $order): void
    {
        CapacityHold::query()
            ->where('order_id', $order->id)
            ->update(['expires_at' => now()->subMinute()]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function pendingRefund(array $overrides = []): Refund
    {
        $fixture = $this->bookingFixture();

        return Refund::query()->create(array_merge([
            'order_id' => $fixture['order']->id,
            'payment_id' => $fixture['payment']->id,
            'amount' => 1000,
            'moneda_codigo' => $fixture['order']->moneda_codigo,
            'estado_codigo' => 'pendiente',
            'idempotency_key' => 'alert-'.Str::lower(Str::random(30)),
            'reason' => 'test',
        ], $overrides));
    }
}

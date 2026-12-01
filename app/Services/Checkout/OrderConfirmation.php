<?php

namespace App\Services\Checkout;

use App\Events\OrderConfirmed;
use App\Events\OrderPaidWithoutCapacity;
use App\Models\CapacityHold;
use App\Models\Departure;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Refund;
use App\Services\Alerts\OperationalAlert;
use App\Services\Availability;
use App\Services\Stripe\StripeGateway;
use App\Services\Stripe\StripeSession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * The single idempotent confirmation path used by the webhook, the success
 * page and the reconciliation command.
 */
final class OrderConfirmation
{
    public function __construct(
        private readonly StripeGateway $gateway,
        private readonly OperationalAlert $alerts,
    ) {}

    public function handlePaidSession(
        Order $order,
        StripeSession $session,
        ?string $eventId = null,
        string $eventType = 'checkout.session.completed',
    ): ConfirmationOutcome {
        try {
            $outcome = DB::transaction(function () use ($order, $session, $eventId, $eventType) {
                if ($eventId !== null) {
                    PaymentEvent::query()->create([
                        'stripe_event_id' => $eventId,
                        'type' => $eventType,
                        'processed_at' => now(),
                    ]);
                }

                $locked = Order::query()->lockForUpdate()->find($order->id);

                if ($locked === null) {
                    return new ConfirmationOutcome(ConfirmationOutcome::IGNORED);
                }

                if (! $this->paymentMatchesOrder($locked, $session)) {
                    return new ConfirmationOutcome(ConfirmationOutcome::IGNORED);
                }

                if (in_array($locked->estado_codigo, ['confirmada', 'pagada_sin_cupo', 'reembolsada', 'cancelada'], true)) {
                    return new ConfirmationOutcome(ConfirmationOutcome::IGNORED);
                }

                $holdsActive = CapacityHold::query()
                    ->where('order_id', $locked->id)
                    ->where('expires_at', '>', now())
                    ->exists();

                if ($holdsActive && $locked->estado_codigo === 'pendiente') {
                    return $this->confirm($locked, $session);
                }

                return $this->confirmLate($locked, $session);
            });
        } catch (UniqueConstraintViolationException) {
            return new ConfirmationOutcome(ConfirmationOutcome::DUPLICATE);
        }

        $this->applySideEffects($order, $outcome);

        return $outcome;
    }

    private function paymentMatchesOrder(Order $order, StripeSession $session): bool
    {
        if (! $session->isPaid()) {
            Log::warning('Stripe session is not paid; order left untouched', [
                'order_id' => $order->id,
                'session_id' => $session->id,
                'payment_status' => $session->paymentStatus,
            ]);

            return false;
        }

        $amountMatches = $session->amountTotal === (int) $order->total;
        $currencyMatches = Str::upper((string) $session->currency) === $order->moneda_codigo;

        if (! $amountMatches || ! $currencyMatches) {
            Log::warning('Stripe session amount or currency does not match the order', [
                'order_id' => $order->id,
                'session_id' => $session->id,
                'session_amount' => $session->amountTotal,
                'order_amount' => $order->total,
                'session_currency' => $session->currency,
                'order_currency' => $order->moneda_codigo,
            ]);

            $this->alerts->notify('webhook.amount_mismatch', __('admin.alerts.codes.webhook_amount_mismatch'), [
                'order_id' => $order->id,
                'booking_code' => $order->booking_code,
                'session_id' => $session->id,
                'session_amount' => $session->amountTotal,
                'order_amount' => (int) $order->total,
                'session_currency' => $session->currency,
                'order_currency' => $order->moneda_codigo,
            ], 'error');

            return false;
        }

        return true;
    }

    private function confirm(Order $order, StripeSession $session): ConfirmationOutcome
    {
        return $this->markConfirmed($order, $session, ['pendiente'], ConfirmationOutcome::CONFIRMED);
    }

    /**
     * Conditional transition to `confirmada` (only from the given states),
     * then item confirmation, payment record and hold release.
     *
     * @param  list<string>  $fromStates
     */
    private function markConfirmed(Order $order, StripeSession $session, array $fromStates, string $outcome): ConfirmationOutcome
    {
        $updated = Order::query()
            ->whereKey($order->id)
            ->whereIn('estado_codigo', $fromStates)
            ->update(['estado_codigo' => 'confirmada']);

        if ($updated !== 1) {
            return new ConfirmationOutcome(ConfirmationOutcome::IGNORED);
        }

        OrderItem::query()
            ->where('order_id', $order->id)
            ->update(['estado_codigo' => 'confirmado']);

        $this->recordPayment($order, $session);

        CapacityHold::query()->where('order_id', $order->id)->delete();

        return new ConfirmationOutcome($outcome);
    }

    /**
     * The payment completed after the capacity hold expired (PAY-10). The
     * departure rows are locked again and capacity is re-checked before
     * deciding between confirming and refunding.
     */
    private function confirmLate(Order $order, StripeSession $session): ConfirmationOutcome
    {
        $departureIds = OrderItem::query()
            ->where('order_id', $order->id)
            ->pluck('departure_id')
            ->unique()
            ->sort()
            ->values()
            ->all();

        Departure::query()
            ->whereIn('id', $departureIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($this->canReserveAgain($order)) {
            return $this->markConfirmed($order, $session, ['pendiente', 'expirada'], ConfirmationOutcome::CONFIRMED_LATE);
        }

        $updated = Order::query()
            ->whereKey($order->id)
            ->whereIn('estado_codigo', ['pendiente', 'expirada'])
            ->update(['estado_codigo' => 'pagada_sin_cupo']);

        if ($updated !== 1) {
            return new ConfirmationOutcome(ConfirmationOutcome::IGNORED);
        }

        OrderItem::query()
            ->where('order_id', $order->id)
            ->where('estado_codigo', 'pendiente')
            ->update(['estado_codigo' => 'cancelado']);

        $payment = $this->recordPayment($order, $session);

        $refund = Refund::query()->firstOrCreate(
            ['idempotency_key' => self::lateRefundKeyFor($order, $session)],
            [
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'amount' => (int) $order->total,
                'moneda_codigo' => $order->moneda_codigo,
                'estado_codigo' => 'pendiente',
                'reason' => 'late_payment_without_capacity',
            ]
        );

        CapacityHold::query()->where('order_id', $order->id)->delete();

        return new ConfirmationOutcome(ConfirmationOutcome::PAID_WITHOUT_CAPACITY, $refund->id);
    }

    private function canReserveAgain(Order $order): bool
    {
        $items = OrderItem::query()
            ->where('order_id', $order->id)
            ->with('lines.category')
            ->get();

        foreach ($items as $item) {
            $departure = Departure::query()->find($item->departure_id);

            if ($departure === null) {
                return false;
            }

            $needed = $item->lines
                ->filter(fn ($line) => $line->category?->occupies_capacity)
                ->sum('quantity');

            if ($needed > Availability::remaining($departure)) {
                return false;
            }
        }

        return true;
    }

    private function recordPayment(Order $order, StripeSession $session): Payment
    {
        $attributes = [
            'order_id' => $order->id,
            'amount' => $session->amountTotal ?? (int) $order->total,
            'moneda_codigo' => Str::upper((string) ($session->currency ?? $order->moneda_codigo)),
            'estado_codigo' => 'pagado',
        ];

        if ($session->paymentIntentId === null) {
            return Payment::query()->create($attributes);
        }

        return Payment::query()->firstOrCreate(
            ['stripe_payment_intent_id' => $session->paymentIntentId],
            $attributes
        );
    }

    private function applySideEffects(Order $order, ConfirmationOutcome $outcome): void
    {
        if ($outcome->status === ConfirmationOutcome::DUPLICATE) {
            return;
        }

        if ($outcome->isConfirmed()) {
            $order->refresh();

            $this->dispatchSafely(new OrderConfirmed($order));

            return;
        }

        if ($outcome->status === ConfirmationOutcome::PAID_WITHOUT_CAPACITY && $outcome->refundId !== null) {
            $refund = Refund::query()->with('payment')->find($outcome->refundId);

            if ($refund !== null) {
                $this->executeRefund($refund);
                $refund->refresh();
            }

            $order->refresh();

            $this->alerts->notify('payment.paid_without_capacity', __('admin.alerts.codes.payment_paid_without_capacity'), [
                'order_id' => $order->id,
                'booking_code' => $order->booking_code,
                'refund_id' => $refund?->id,
                'refund_state' => $refund?->estado_codigo,
                'amount' => (int) $order->total,
                'currency' => $order->moneda_codigo,
            ], 'critical');

            $this->dispatchSafely(new OrderPaidWithoutCapacity($order, $refund));
        }
    }

    public function executeRefund(Refund $refund): void
    {
        if ($refund->estado_codigo === 'completado') {
            return;
        }

        $payment = $refund->payment;

        if ($payment === null || $payment->stripe_payment_intent_id === null) {
            Log::error('Refund cannot be sent to Stripe: missing payment intent', [
                'refund_id' => $refund->id,
                'order_id' => $refund->order_id,
            ]);

            return;
        }

        try {
            $result = $this->gateway->createRefund([
                'payment_intent' => $payment->stripe_payment_intent_id,
                'amount' => (int) $refund->amount,
                'reason' => 'requested_by_customer',
            ], $refund->idempotency_key);

            $refund->forceFill([
                'estado_codigo' => 'completado',
                'stripe_refund_id' => $result->id,
            ])->save();
        } catch (Throwable $exception) {
            Log::error('Stripe refund failed; keeping it pending', [
                'refund_id' => $refund->id,
                'order_id' => $refund->order_id,
                'exception' => $exception,
            ]);

            $this->alerts->notify('refund.outcome_unknown', __('admin.alerts.codes.refund_outcome_unknown'), [
                'refund_id' => $refund->id,
                'order_id' => $refund->order_id,
                'amount' => (int) $refund->amount,
                'currency' => $refund->moneda_codigo,
                'error' => $exception::class,
            ], 'warning');
        }
    }

    /**
     * Stable per order+session, so the webhook, the success page and the
     * reconciliation command share the same Stripe idempotency key.
     */
    public static function lateRefundKeyFor(Order $order, StripeSession $session): string
    {
        return 'late-refund-'.$order->id.'-'.substr(hash('sha256', $session->id), 0, 24);
    }

    private function dispatchSafely(object $event): void
    {
        try {
            event($event);
        } catch (Throwable $exception) {
            Log::error('Order event listener failed', [
                'event' => $event::class,
                'exception' => $exception,
            ]);
        }
    }
}

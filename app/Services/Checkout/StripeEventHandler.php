<?php

namespace App\Services\Checkout;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Refund;
use App\Services\Alerts\OperationalAlert;
use App\Services\Stripe\StripeSession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class StripeEventHandler
{
    public function __construct(
        private readonly OrderConfirmation $confirmation,
        private readonly OrderExpiration $expiration,
        private readonly OperationalAlert $alerts,
    ) {}

    /**
     * @param  array<string, mixed>  $event
     */
    public function handle(array $event): void
    {
        $type = (string) ($event['type'] ?? '');
        $object = is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];
        $eventId = isset($event['id']) ? (string) $event['id'] : null;

        match ($type) {
            'checkout.session.completed' => $this->sessionCompleted($object, $eventId, $type),
            'checkout.session.expired' => $this->sessionExpired($object, $eventId, $type),
            'refund.failed' => $this->refundFailed($object, $eventId, $type),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function sessionCompleted(array $object, ?string $eventId, string $type): void
    {
        $session = StripeSession::fromArray($object);
        $order = $this->findOrder($session);

        if ($order === null) {
            $this->recordOnly($eventId, $type);

            return;
        }

        $this->confirmation->handlePaidSession($order, $session, $eventId, $type);
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function sessionExpired(array $object, ?string $eventId, string $type): void
    {
        $session = StripeSession::fromArray($object);
        $order = $this->findOrder($session);

        if ($order === null) {
            $this->recordOnly($eventId, $type);

            return;
        }

        try {
            $this->expiration->expire($order, $eventId, $type);
        } catch (UniqueConstraintViolationException) {
            // Duplicate delivery: already processed.
        }
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function refundFailed(array $object, ?string $eventId, string $type): void
    {
        if ($eventId === null) {
            return;
        }

        try {
            DB::transaction(function () use ($object, $eventId, $type) {
                PaymentEvent::query()->create([
                    'stripe_event_id' => $eventId,
                    'type' => $type,
                    'processed_at' => now(),
                ]);

                $refund = Refund::query()
                    ->where('stripe_refund_id', (string) ($object['id'] ?? ''))
                    ->lockForUpdate()
                    ->first();

                if ($refund === null) {
                    $paymentIntent = $object['payment_intent'] ?? null;

                    if (is_array($paymentIntent)) {
                        $paymentIntent = $paymentIntent['id'] ?? null;
                    }

                    $payment = is_string($paymentIntent) && $paymentIntent !== ''
                        ? Payment::query()->where('stripe_payment_intent_id', $paymentIntent)->first()
                        : null;

                    if ($payment !== null) {
                        $refund = Refund::query()
                            ->where('payment_id', $payment->id)
                            ->where('amount', (int) ($object['amount'] ?? 0))
                            ->where('estado_codigo', 'pendiente')
                            ->lockForUpdate()
                            ->first();
                    }
                }

                if ($refund === null) {
                    Log::warning('refund.failed received for an unknown refund', [
                        'stripe_refund_id' => $object['id'] ?? null,
                    ]);

                    return;
                }

                $refund->forceFill(['estado_codigo' => 'fallido'])->save();

                $this->alerts->notify('refund.failed', __('admin.alerts.codes.refund_failed'), [
                    'refund_id' => $refund->id,
                    'order_id' => $refund->order_id,
                    'stripe_refund_id' => $object['id'] ?? null,
                    'amount' => (int) $refund->amount,
                    'currency' => $refund->moneda_codigo,
                ], 'error');
            });
        } catch (UniqueConstraintViolationException) {
            // Duplicate delivery: already processed.
        }
    }

    private function findOrder(StripeSession $session): ?Order
    {
        $orderId = $session->metadata['order_id'] ?? null;

        if (is_numeric($orderId)) {
            $order = Order::query()->find((int) $orderId);

            if ($order !== null) {
                return $order;
            }
        }

        return Order::query()->where('stripe_session_id', $session->id)->first();
    }

    private function recordOnly(?string $eventId, string $type): void
    {
        if ($eventId === null) {
            return;
        }

        try {
            PaymentEvent::query()->create([
                'stripe_event_id' => $eventId,
                'type' => $type,
                'processed_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Duplicate delivery: already processed.
        }
    }
}

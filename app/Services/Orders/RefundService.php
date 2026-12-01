<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\Admin\AuditLogger;
use App\Services\Alerts\OperationalAlert;
use App\Services\Currency;
use App\Services\Stripe\StripeGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiConnectionException;
use Stripe\Exception\ApiErrorException;
use Throwable;

/**
 * Single path for every refund: manual admin refunds and refunds created by a
 * cancellation. The order row is locked for the whole money check, and the
 * gateway is only called after the refund row is committed.
 */
final class RefundService
{
    public function __construct(
        private readonly StripeGateway $gateway,
        private readonly AuditLogger $audit,
        private readonly OperationalAlert $alerts,
    ) {}

    /**
     * Manual refund from the panel (admin only).
     */
    public function refund(
        Order $order,
        int $amount,
        string $reason,
        string $requestToken,
        ?OrderItem $item = null,
    ): Refund {
        Gate::authorize('refund', $order);

        $reason = trim($reason);
        $requestToken = trim($requestToken);

        if ($amount < 1) {
            throw new RefundException(__('admin.bookings.errors.amount_invalid'));
        }

        if ($reason === '') {
            throw new RefundException(__('admin.bookings.errors.reason_required'));
        }

        if ($requestToken === '') {
            throw new RefundException(__('admin.bookings.errors.request_token_required'));
        }

        $key = self::manualKey($order, $requestToken);

        [$refund, $created] = DB::transaction(function () use ($order, $amount, $reason, $key, $item): array {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            $existing = Refund::query()
                ->where('idempotency_key', $key)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return [$existing, false];
            }

            return [$this->createLocked($lockedOrder, $amount, $reason, $key, $item), true];
        });

        if ($created) {
            $this->execute($refund);
        } elseif ($refund->estado_codigo === 'pendiente') {
            // A previous process may have committed the row and crashed before
            // reaching Stripe; the same idempotency key makes the retry safe.
            $this->execute($refund);
        } elseif ($refund->estado_codigo === 'fallido') {
            throw new RefundException(__('admin.bookings.errors.previous_failed'));
        }

        return $refund->refresh();
    }

    /**
     * Creates the refund row with the money checks. The caller must already be
     * inside a transaction holding the order row lock.
     */
    public function createLocked(
        Order $order,
        int $amount,
        string $reason,
        string $idempotencyKey,
        ?OrderItem $item = null,
    ): Refund {
        $existing = Refund::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($existing !== null) {
            return $existing;
        }

        if ($amount < 1) {
            throw new RefundException(__('admin.bookings.errors.amount_invalid'));
        }

        if (trim($reason) === '') {
            throw new RefundException(__('admin.bookings.errors.reason_required'));
        }

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->where('estado_codigo', 'pagado')
            ->whereNotNull('stripe_payment_intent_id')
            ->orderByDesc('id')
            ->first();

        if ($payment === null) {
            throw new RefundException(__('admin.bookings.errors.no_payment'));
        }

        if ($payment->moneda_codigo !== $order->moneda_codigo) {
            throw new RefundException(__('admin.bookings.errors.currency_mismatch'));
        }

        $available = $this->available($order);

        if ($amount > $available) {
            throw new RefundException(__('admin.bookings.errors.exceeds_paid', [
                'available' => Currency::format($available, $order->moneda_codigo),
            ]));
        }

        $refund = Refund::query()->create([
            'order_id' => $order->id,
            'order_item_id' => $item?->id,
            'payment_id' => $payment->id,
            'amount' => $amount,
            'moneda_codigo' => $order->moneda_codigo,
            'estado_codigo' => 'pendiente',
            'idempotency_key' => $idempotencyKey,
            'reason' => $reason,
        ]);

        $this->audit->log('order.refund.created', 'order', $order->id, null, [
            'refund_id' => $refund->id,
            'order_item_id' => $item?->id,
            'amount' => $amount,
            'moneda_codigo' => $order->moneda_codigo,
            'reason' => $reason,
        ]);

        return $refund;
    }

    /**
     * Sends a committed pending refund to Stripe. A failure leaves the row as
     * `fallido` so it can be reviewed from the panel.
     */
    public function execute(Refund $refund): void
    {
        if ($refund->estado_codigo === 'completado') {
            return;
        }

        $payment = $refund->payment;

        if ($payment === null || $payment->stripe_payment_intent_id === null) {
            $this->markFailed($refund);

            throw new RefundException(__('admin.bookings.errors.no_payment'));
        }

        try {
            $result = $this->gateway->createRefund([
                'payment_intent' => $payment->stripe_payment_intent_id,
                'amount' => (int) $refund->amount,
                'reason' => 'requested_by_customer',
            ], $refund->idempotency_key);
        } catch (Throwable $exception) {
            if (! self::isDefiniteRejection($exception)) {
                // A timeout or a 5xx does not tell whether Stripe created the
                // refund. Marking it `fallido` would free the amount and allow a
                // second refund with a new key (a double refund), so the row stays
                // `pendiente` and a retry with the SAME key is safe (Stripe returns
                // the original result).
                Log::error('Stripe refund outcome unknown; refund left pending for a retry with the same key', [
                    'refund_id' => $refund->id,
                    'order_id' => $refund->order_id,
                    'exception' => $exception,
                ]);

                $this->audit->log('order.refund.unknown_outcome', 'order', $refund->order_id, null, [
                    'refund_id' => $refund->id,
                ]);

                $this->alerts->notify('refund.outcome_unknown', __('admin.alerts.codes.refund_outcome_unknown'), [
                    'refund_id' => $refund->id,
                    'order_id' => $refund->order_id,
                    'amount' => (int) $refund->amount,
                    'currency' => $refund->moneda_codigo,
                    'error' => $exception::class,
                ], 'warning');

                throw new RefundException(__('admin.bookings.errors.outcome_unknown'), previous: $exception);
            }

            Log::error('Stripe rejected the refund; refund marked as failed', [
                'refund_id' => $refund->id,
                'order_id' => $refund->order_id,
                'exception' => $exception,
            ]);

            $this->markFailed($refund);

            $this->alerts->notify('refund.failed', __('admin.alerts.codes.refund_failed'), [
                'refund_id' => $refund->id,
                'order_id' => $refund->order_id,
                'amount' => (int) $refund->amount,
                'currency' => $refund->moneda_codigo,
                'error' => $exception::class,
            ], 'error');

            throw new RefundException(__('admin.bookings.errors.gateway_failed'), previous: $exception);
        }

        $refund->forceFill([
            'estado_codigo' => 'completado',
            'stripe_refund_id' => $result->id,
        ])->save();

        $this->audit->log('order.refund.completed', 'order', $refund->order_id, null, [
            'refund_id' => $refund->id,
            'stripe_refund_id' => $result->id,
        ]);
    }

    /**
     * Amount that can still be refunded: paid minus every non-failed refund.
     */
    public function available(Order $order): int
    {
        $paid = (int) Payment::query()
            ->where('order_id', $order->id)
            ->where('estado_codigo', 'pagado')
            ->sum('amount');

        $reserved = (int) Refund::query()
            ->where('order_id', $order->id)
            ->where('estado_codigo', '!=', 'fallido')
            ->sum('amount');

        return max(0, $paid - $reserved);
    }

    /**
     * True only when Stripe answered with a client error (4xx): the refund was
     * definitely not created. Connection problems and 5xx errors are not.
     */
    private static function isDefiniteRejection(Throwable $exception): bool
    {
        return $exception instanceof ApiErrorException
            && ! $exception instanceof ApiConnectionException
            && ($exception->getHttpStatus() ?? 0) >= 400
            && ($exception->getHttpStatus() ?? 0) < 500;
    }

    public static function manualKey(Order $order, string $requestToken): string
    {
        return 'refund-'.$order->id.'-'.substr(hash('sha256', $requestToken), 0, 40);
    }

    private function markFailed(Refund $refund): void
    {
        $refund->forceFill(['estado_codigo' => 'fallido'])->save();

        $this->audit->log('order.refund.failed', 'order', $refund->order_id, ['estado_codigo' => 'pendiente'], [
            'refund_id' => $refund->id,
            'estado_codigo' => 'fallido',
        ]);
    }
}

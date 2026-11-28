<?php

namespace App\Services\Orders;

use App\Events\OrderItemCancelled;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use App\Services\Admin\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Cancels one order item and refunds it by policy. The order row lock
 * serializes concurrent cancellations and refunds of the same order.
 */
final class CancellationService
{
    public function __construct(
        private readonly RefundService $refunds,
        private readonly AuditLogger $audit,
    ) {}

    public function cancel(
        OrderItem $item,
        bool $operatorInitiated,
        ?int $amount,
        string $reason,
        string $requestToken,
    ): CancellationResult {
        Gate::authorize('cancel', $item->order);

        return $this->cancelWithPolicy($item, $operatorInitiated, $amount, $reason, $requestToken);
    }

    /**
     * Same cancellation without the admin gate. The customer self-service
     * path calls this with a null amount and the self-service flag, so the
     * cancellation window is re-checked on the locked row and decides the
     * refund.
     */
    public function cancelWithPolicy(
        OrderItem $item,
        bool $operatorInitiated,
        ?int $amount,
        string $reason,
        string $requestToken,
        bool $customerSelfService = false,
    ): CancellationResult {
        $reason = trim($reason);
        $requestToken = trim($requestToken);

        if ($reason === '') {
            throw new CancellationException(__('admin.bookings.errors.reason_required'));
        }

        if ($requestToken === '') {
            throw new CancellationException(__('admin.bookings.errors.request_token_required'));
        }

        $refund = null;
        $order = null;
        $lockedItem = null;

        DB::transaction(function () use ($item, $operatorInitiated, $amount, $reason, $requestToken, $customerSelfService, &$refund, &$order, &$lockedItem): void {
            $order = Order::query()->lockForUpdate()->findOrFail($item->order_id);

            if ($order->estado_codigo !== 'confirmada') {
                throw new CancellationException(__('admin.bookings.errors.order_not_cancellable'));
            }

            $lockedItem = OrderItem::query()->whereKey($item->id)->lockForUpdate()->first();

            if ($lockedItem === null || $lockedItem->estado_codigo !== 'confirmado') {
                throw new CancellationException(__('admin.bookings.errors.item_not_cancellable'));
            }

            $departure = $lockedItem->departure()->with('tour')->first();

            if ($departure === null) {
                throw new CancellationException(__('admin.bookings.errors.item_not_cancellable'));
            }

            // The page may be stale: re-check the policy on the locked row so a
            // customer can never cancel inside the window, even by racing it.
            if ($customerSelfService && ! $this->fullRefundDue($lockedItem)) {
                throw new CancellationException(__('admin.bookings.errors.within_window'));
            }

            $subtotal = (int) $lockedItem->subtotal;
            $refundAmount = $this->policyRefundAmount($lockedItem, $operatorInitiated, $amount);

            if ($refundAmount < 0 || $refundAmount > $subtotal) {
                throw new CancellationException(__('admin.bookings.errors.amount_range', [
                    'max' => $subtotal,
                ]));
            }

            $updated = OrderItem::query()
                ->whereKey($lockedItem->id)
                ->where('estado_codigo', 'confirmado')
                ->update(['estado_codigo' => 'cancelado']);

            if ($updated !== 1) {
                throw new CancellationException(__('admin.bookings.errors.item_not_cancellable'));
            }

            if ($refundAmount > 0) {
                $key = 'cancel-refund-'.$order->id.'-'.$lockedItem->id.'-'.substr(hash('sha256', $requestToken), 0, 32);

                try {
                    $refund = $this->refunds->createLocked($order, $refundAmount, $reason, $key, $lockedItem);
                } catch (RefundException $exception) {
                    throw new CancellationException($exception->getMessage(), previous: $exception);
                }
            }

            $this->cancelOrderWhenEveryItemIsCancelled($order);

            $this->audit->log('order.item.cancelled', 'order', $order->id, [
                'order_item_id' => $lockedItem->id,
                'estado_codigo' => 'confirmado',
                'departure_id' => $lockedItem->departure_id,
            ], [
                'order_item_id' => $lockedItem->id,
                'estado_codigo' => 'cancelado',
                'operator_initiated' => $operatorInitiated,
                'refund_id' => $refund?->id,
                'refund_amount' => $refund?->amount,
            ]);
        });

        $refundError = null;

        if ($refund !== null) {
            try {
                $this->refunds->execute($refund);
            } catch (RefundException $exception) {
                $refundError = $exception->getMessage();
            }
        }

        // The transaction is committed at this point (and the refund attempt has
        // a final state), so listeners can safely read the money rows. Both the
        // customer and the admin paths notify the traveler.
        $refund = $refund?->refresh();
        $lockedItem = $lockedItem?->refresh();

        if ($order !== null && $lockedItem !== null) {
            event(new OrderItemCancelled($order, $lockedItem, $refund, $customerSelfService));
        }

        return new CancellationResult($refund, $refundError);
    }

    /**
     * Refund a cancellation should issue: full subtotal for an operator
     * cancellation or outside the window, otherwise the admin amount (0 when a
     * customer self-service call does not pass one).
     */
    public function policyRefundAmount(OrderItem $item, bool $operatorInitiated = false, ?int $amount = null): int
    {
        if ($operatorInitiated || $this->fullRefundDue($item)) {
            return (int) $item->subtotal;
        }

        return $amount ?? 0;
    }

    /**
     * Policy check shared with a future customer self-service cancellation:
     * outside the cancellation window the whole item subtotal is refunded.
     */
    public function fullRefundDue(OrderItem $item): bool
    {
        $departure = $item->departure;

        if ($departure === null) {
            return false;
        }

        $hours = (int) ($departure->tour?->cancellation_hours ?? 0);

        return $departure->starts_at->gt(now()->addHours($hours));
    }

    private function cancelOrderWhenEveryItemIsCancelled(Order $order): void
    {
        $hasActiveItem = OrderItem::query()
            ->where('order_id', $order->id)
            ->where('estado_codigo', '!=', 'cancelado')
            ->exists();

        if ($hasActiveItem) {
            return;
        }

        Order::query()
            ->whereKey($order->id)
            ->where('estado_codigo', 'confirmada')
            ->update(['estado_codigo' => 'cancelada']);
    }
}

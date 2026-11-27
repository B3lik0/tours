<?php

namespace App\Services\Checkout;

use App\Models\CapacityHold;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class OrderExpiration
{
    /**
     * Expires a pending order and releases its holds. The state transition is
     * conditional, so a confirmation that won the row lock is never undone.
     *
     * @throws UniqueConstraintViolationException when the webhook event was already stored
     */
    public function expire(Order $order, ?string $eventId = null, string $eventType = 'checkout.session.expired'): bool
    {
        return DB::transaction(function () use ($order, $eventId, $eventType) {
            if ($eventId !== null) {
                PaymentEvent::create([
                    'stripe_event_id' => $eventId,
                    'type' => $eventType,
                    'processed_at' => now(),
                ]);
            }

            $locked = Order::query()->lockForUpdate()->find($order->id);

            if ($locked === null || $locked->estado_codigo !== 'pendiente') {
                return false;
            }

            $updated = Order::query()
                ->whereKey($locked->id)
                ->where('estado_codigo', 'pendiente')
                ->update(['estado_codigo' => 'expirada']);

            if ($updated !== 1) {
                return false;
            }

            OrderItem::query()
                ->where('order_id', $locked->id)
                ->update(['estado_codigo' => 'cancelado']);

            CapacityHold::query()->where('order_id', $locked->id)->delete();

            return true;
        });
    }

    /**
     * Rolls back an order whose Stripe session could not be created.
     */
    public function releaseAfterFailedSession(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $locked = Order::query()->lockForUpdate()->find($order->id);

            if ($locked === null) {
                return;
            }

            if ($locked->estado_codigo === 'pendiente') {
                Order::query()
                    ->whereKey($locked->id)
                    ->where('estado_codigo', 'pendiente')
                    ->update(['estado_codigo' => 'expirada']);
            }

            OrderItem::query()
                ->where('order_id', $locked->id)
                ->update(['estado_codigo' => 'cancelado']);

            CapacityHold::query()->where('order_id', $locked->id)->delete();

            $locked->forceFill(['stripe_session_id' => null])->save();
        });
    }
}

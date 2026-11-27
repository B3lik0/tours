<?php

namespace App\Services\Orders;

use App\Models\Departure;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Admin\AuditLogger;
use App\Services\Availability;
use App\Services\Currency;
use App\Services\PriceResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Moves a confirmed item to another departure of the same tour with an equal
 * total. Both departure rows are locked in ascending id order and nothing is
 * written unless every check passes.
 */
final class RescheduleService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function reschedule(OrderItem $item, int $destinationId): Departure
    {
        Gate::authorize('reschedule', $item->order);

        return DB::transaction(function () use ($item, $destinationId): Departure {
            $order = Order::query()->lockForUpdate()->findOrFail($item->order_id);

            if ($order->estado_codigo !== 'confirmada') {
                throw new RescheduleException(__('admin.bookings.errors.order_not_reschedulable'));
            }

            $lockedItem = OrderItem::query()->whereKey($item->id)->lockForUpdate()->first();

            if ($lockedItem === null || $lockedItem->estado_codigo !== 'confirmado') {
                throw new RescheduleException(__('admin.bookings.errors.item_not_reschedulable'));
            }

            $currentDepartureId = (int) $lockedItem->departure_id;

            if ($currentDepartureId === $destinationId) {
                throw new RescheduleException(__('admin.bookings.errors.same_departure'));
            }

            // Lock both rows before reading capacity so the availability check
            // uses a snapshot taken after the departure lock is held.
            $lockedDepartures = Departure::query()
                ->whereIn('id', array_values(array_unique([$currentDepartureId, $destinationId])))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $destination = $lockedDepartures->get($destinationId);
            $current = $lockedDepartures->get($currentDepartureId);

            if ($destination === null || $current === null) {
                throw new RescheduleException(__('admin.bookings.errors.departure_not_found'));
            }

            if ((int) $destination->tour_id !== (int) $current->tour_id) {
                throw new RescheduleException(__('admin.bookings.errors.other_tour'));
            }

            if ($destination->estado_codigo !== 'abierta') {
                throw new RescheduleException(__('admin.bookings.errors.departure_closed'));
            }

            if ($destination->starts_at->lte(now())) {
                throw new RescheduleException(__('admin.bookings.errors.departure_past'));
            }

            $lines = $lockedItem->lines()->with('category')->get();
            $needed = (int) $lines
                ->filter(fn ($line) => $line->category?->occupies_capacity)
                ->sum('quantity');

            if ($needed > Availability::remaining($destination)) {
                throw new RescheduleException(__('admin.bookings.errors.capacity'));
            }

            $newTotal = 0;

            foreach ($lines as $line) {
                if ($line->category === null) {
                    throw new RescheduleException(__('admin.bookings.errors.missing_price', [
                        'category' => $line->name,
                    ]));
                }

                $unitPrice = PriceResolver::unitPrice($line->category, $destination, $order->moneda_codigo);

                if ($unitPrice === null) {
                    throw new RescheduleException(__('admin.bookings.errors.missing_price', [
                        'category' => $line->name,
                    ]));
                }

                $newTotal += $unitPrice * (int) $line->quantity;
            }

            if ($newTotal !== (int) $lockedItem->subtotal) {
                throw new RescheduleException(__('admin.bookings.errors.price_mismatch', [
                    'new' => Currency::format($newTotal, $order->moneda_codigo),
                    'current' => Currency::format((int) $lockedItem->subtotal, $order->moneda_codigo),
                ]));
            }

            $updated = OrderItem::query()
                ->whereKey($lockedItem->id)
                ->where('estado_codigo', 'confirmado')
                ->where('departure_id', $current->id)
                ->update(['departure_id' => $destination->id]);

            if ($updated !== 1) {
                throw new RescheduleException(__('admin.bookings.errors.item_not_reschedulable'));
            }

            $this->audit->log('order.item.rescheduled', 'order', $order->id, [
                'order_item_id' => $lockedItem->id,
                'departure_id' => $current->id,
                'starts_at' => $current->starts_at->toIso8601String(),
            ], [
                'order_item_id' => $lockedItem->id,
                'departure_id' => $destination->id,
                'starts_at' => $destination->starts_at->toIso8601String(),
            ]);

            return $destination;
        });
    }
}

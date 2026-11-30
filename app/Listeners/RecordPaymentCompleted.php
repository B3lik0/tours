<?php

namespace App\Listeners;

use App\Events\OrderConfirmed;
use App\Services\Analytics\Analytics;

/**
 * The webhook confirms an order without a browser session, so the visitor
 * hash is derived from the order id instead of a session id.
 */
final class RecordPaymentCompleted
{
    public function __construct(private readonly Analytics $analytics) {}

    public function handle(OrderConfirmed $event): void
    {
        $order = $event->order;
        $item = $order->items()->with('departure')->first();

        $this->analytics->record(Analytics::PAYMENT_COMPLETED, [
            'order_id' => $order->id,
            'tour_id' => $item?->departure?->tour_id,
            'locale' => $order->locale,
            'moneda_codigo' => $order->moneda_codigo,
            'visitor_hash' => hash_hmac('sha256', 'order:'.$order->id, (string) config('app.key')),
        ]);
    }
}

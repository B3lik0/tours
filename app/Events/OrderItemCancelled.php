<?php

namespace App\Events;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;

/**
 * One order item was cancelled. Dispatched after the cancellation transaction
 * commits, for both the customer self-service and the admin paths.
 */
final class OrderItemCancelled
{
    public function __construct(
        public Order $order,
        public OrderItem $item,
        public ?Refund $refund,
        public bool $byCustomer,
    ) {}
}

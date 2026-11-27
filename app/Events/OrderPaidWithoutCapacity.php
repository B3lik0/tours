<?php

namespace App\Events;

use App\Models\Order;
use App\Models\Refund;

final class OrderPaidWithoutCapacity
{
    public function __construct(
        public Order $order,
        public ?Refund $refund,
    ) {}
}

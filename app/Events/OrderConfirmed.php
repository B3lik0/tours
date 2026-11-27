<?php

namespace App\Events;

use App\Models\Order;

final class OrderConfirmed
{
    public function __construct(public Order $order) {}
}

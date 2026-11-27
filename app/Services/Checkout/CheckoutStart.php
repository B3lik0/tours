<?php

namespace App\Services\Checkout;

use App\Models\Order;

final readonly class CheckoutStart
{
    public function __construct(
        public Order $order,
        public string $redirectUrl,
    ) {}
}

<?php

namespace Tests\Feature\Checkout\Concerns;

use App\Models\Order;
use App\Models\OrderItem;

trait BuildsVoucherOrders
{
    protected function voucherOrder(
        string $locale = 'es',
        string $orderState = 'confirmada',
        string $itemState = 'confirmado',
    ): Order {
        $departure = $this->departure();
        $this->addCart($departure, [$this->adult($departure->tour)->id => 1]);

        $order = $this->startCheckout(['locale' => $locale])->order->fresh();

        Order::query()->whereKey($order->id)->update(['estado_codigo' => $orderState]);
        OrderItem::query()->where('order_id', $order->id)->update(['estado_codigo' => $itemState]);

        return $order->fresh();
    }
}

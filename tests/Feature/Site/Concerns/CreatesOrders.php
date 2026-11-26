<?php

namespace Tests\Feature\Site\Concerns;

use App\Models\Departure;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemLine;
use App\Models\ParticipantCategory;
use Illuminate\Support\Str;

trait CreatesOrders
{
    protected function createOrder(string $currency = 'MXN'): Order
    {
        return Order::create([
            'public_token' => Str::random(40),
            'booking_code' => 'BK'.Str::upper(Str::random(8)),
            'contact_name' => 'Test Traveler',
            'contact_email' => 'traveler@example.com',
            'estado_codigo' => 'pendiente',
            'total' => 0,
            'moneda_codigo' => $currency,
        ]);
    }

    protected function createOrderItem(Order $order, Departure $departure, string $state = 'confirmado'): OrderItem
    {
        return OrderItem::create([
            'order_id' => $order->id,
            'departure_id' => $departure->id,
            'estado_codigo' => $state,
            'subtotal' => 0,
        ]);
    }

    protected function createLine(
        OrderItem $item,
        ParticipantCategory $category,
        int $quantity,
        ?string $name = null
    ): OrderItemLine {
        return OrderItemLine::create([
            'order_item_id' => $item->id,
            'participant_category_id' => $category->id,
            'name' => $name ?? 'Traveler',
            'quantity' => $quantity,
            'base_price' => 0,
            'public_price' => 0,
            'fee_percentage_bp' => 0,
        ]);
    }
}

<?php

namespace Tests\Feature\Admin\Concerns;

use App\Models\Departure;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemLine;
use App\Models\Payment;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\PriceResolver;
use Illuminate\Support\Str;

trait BuildsBookings
{
    protected function bookingTour(string $slug = 'chichen-itza-clasico'): Tour
    {
        return Tour::query()->where('slug', $slug)->firstOrFail();
    }

    protected function bookingCategory(?Tour $tour = null): ParticipantCategory
    {
        $tour ??= $this->bookingTour();

        return $tour->categories()->where('is_reference_from', true)->firstOrFail();
    }

    protected function bookingDeparture(?Tour $tour = null, int $offset = 0): Departure
    {
        $tour ??= $this->bookingTour();

        return $tour->departures()
            ->where('estado_codigo', 'abierta')
            ->where('starts_at', '>', now()->addDays(2))
            ->orderBy('starts_at')
            ->skip($offset)
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeBookingOrder(array $overrides = []): Order
    {
        return Order::query()->create(array_merge([
            'public_token' => Str::random(48),
            'booking_code' => 'BK'.Str::upper(Str::random(8)),
            'contact_name' => 'Ana Traveler '.Str::upper(Str::random(5)),
            'contact_email' => 'ana+'.Str::lower(Str::random(6)).'@example.com',
            'contact_phone' => '+52 998 123 4567',
            'estado_codigo' => 'confirmada',
            'total' => 0,
            'moneda_codigo' => 'MXN',
            'terms_accepted_at' => now(),
        ], $overrides));
    }

    protected function addBookingItem(
        Order $order,
        ?Departure $departure = null,
        ?ParticipantCategory $category = null,
        int $quantity = 2,
        string $state = 'confirmado',
        ?int $basePrice = null,
        ?int $publicPrice = null,
        int $feeBasisPoints = 0,
    ): OrderItem {
        $departure ??= $this->bookingDeparture();
        $category ??= $this->bookingCategory($departure->tour);

        $unitPrice = $publicPrice ?? PriceResolver::unitPrice($category, $departure, $order->moneda_codigo) ?? 0;
        $unitBase = $basePrice ?? PriceResolver::basePrice($category, $departure, $order->moneda_codigo) ?? 0;
        $subtotal = $unitPrice * $quantity;

        $item = OrderItem::query()->create([
            'order_id' => $order->id,
            'departure_id' => $departure->id,
            'estado_codigo' => $state,
            'subtotal' => $subtotal,
        ]);

        OrderItemLine::query()->create([
            'order_item_id' => $item->id,
            'participant_category_id' => $category->id,
            'name' => 'Adulto (12+)',
            'quantity' => $quantity,
            'base_price' => $unitBase,
            'public_price' => $unitPrice,
            'fee_percentage_bp' => $feeBasisPoints,
        ]);

        $order->forceFill(['total' => (int) $order->total + $subtotal])->save();

        return $item;
    }

    protected function addBookingPayment(Order $order, ?int $amount = null, ?string $currency = null, string $state = 'pagado'): Payment
    {
        return Payment::query()->create([
            'order_id' => $order->id,
            'stripe_payment_intent_id' => 'pi_test_'.Str::lower(Str::random(16)),
            'amount' => $amount ?? (int) $order->total,
            'moneda_codigo' => $currency ?? $order->moneda_codigo,
            'estado_codigo' => $state,
        ]);
    }

    /**
     * @return array{order: Order, item: OrderItem, departure: Departure, category: ParticipantCategory, payment: Payment}
     */
    protected function bookingFixture(
        string $tourSlug = 'chichen-itza-clasico',
        int $offset = 0,
        int $quantity = 2,
        string $currency = 'MXN',
        string $orderState = 'confirmada',
        string $itemState = 'confirmado',
    ): array {
        $tour = $this->bookingTour($tourSlug);
        $departure = $this->bookingDeparture($tour, $offset);
        $category = $this->bookingCategory($tour);

        $order = $this->makeBookingOrder([
            'estado_codigo' => $orderState,
            'moneda_codigo' => $currency,
        ]);
        $item = $this->addBookingItem($order, $departure, $category, $quantity, $itemState);
        $payment = $this->addBookingPayment($order);

        return [
            'order' => $order->refresh(),
            'item' => $item->refresh(),
            'departure' => $departure,
            'category' => $category,
            'payment' => $payment,
        ];
    }
}

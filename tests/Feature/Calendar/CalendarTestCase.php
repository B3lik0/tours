<?php

namespace Tests\Feature\Calendar;

use App\Models\Departure;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use Tests\Feature\Checkout\CheckoutTestCase;

abstract class CalendarTestCase extends CheckoutTestCase
{
    protected function confirmedOrder(string $locale = 'es'): Order
    {
        return $this->confirmedOrderWithDepartures([$this->departure()], $locale);
    }

    /**
     * @param  list<Departure>  $departures
     */
    protected function confirmedOrderWithDepartures(array $departures, string $locale = 'es'): Order
    {
        $category = $this->adult($departures[0]->tour);

        return $this->orderWithDepartures($departures, $category, $locale, 'confirmada', 'confirmado');
    }

    protected function pendingOrder(string $locale = 'es'): Order
    {
        $departure = $this->departure();

        return $this->orderWithDepartures([$departure], $this->adult($departure->tour), $locale, 'pendiente', 'pendiente');
    }

    protected function secondDeparture(Tour $tour): Departure
    {
        return $tour->departures()
            ->where('starts_at', '>', now()->addHours($tour->booking_cutoff_hours))
            ->whereDoesntHave('prices')
            ->orderBy('starts_at')
            ->skip(1)
            ->firstOrFail();
    }

    /**
     * @param  list<Departure>  $departures
     */
    private function orderWithDepartures(
        array $departures,
        ParticipantCategory $category,
        string $locale,
        string $orderState,
        string $itemState,
    ): Order {
        foreach ($departures as $departure) {
            $this->addCart($departure, [$category->id => 1]);
        }

        $order = $this->startCheckout(['locale' => $locale])->order->fresh();

        Order::query()->whereKey($order->id)->update(['estado_codigo' => $orderState]);
        OrderItem::query()->where('order_id', $order->id)->update(['estado_codigo' => $itemState]);

        return $order->fresh();
    }
}

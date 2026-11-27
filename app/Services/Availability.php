<?php

namespace App\Services;

use App\Models\CapacityHold;
use App\Models\Departure;
use App\Models\OrderItemLine;

/**
 * Computes remaining capacity without writing or locking.
 *
 * L4 (checkout) reuses this class and must add row locking around the hold
 * creation so two requests cannot oversell the same departure.
 */
final class Availability
{
    public static function remaining(Departure $departure): int
    {
        return max(0, $departure->capacity - self::used($departure));
    }

    /**
     * People already committed to the departure by confirmed lines and active holds.
     */
    public static function used(Departure $departure): int
    {
        $confirmedPeople = (int) OrderItemLine::query()
            ->whereHas('orderItem', function ($query) use ($departure) {
                $query->where('departure_id', $departure->id)
                    ->where('estado_codigo', 'confirmado');
            })
            ->whereHas('category', fn ($query) => $query->where('occupies_capacity', true))
            ->sum('quantity');

        $heldPeople = (int) CapacityHold::query()
            ->where('departure_id', $departure->id)
            ->where('expires_at', '>', now())
            ->sum('people');

        return $confirmedPeople + $heldPeople;
    }
}

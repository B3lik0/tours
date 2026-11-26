<?php

namespace App\Services;

use App\Models\Tour;
use Illuminate\Support\Facades\Cache;

final class TourCatalog
{
    /**
     * Cached "from" price, keyed per tour and currency.
     */
    public static function startingPrice(Tour $tour, string $currency): ?int
    {
        $currency = strtoupper($currency);

        return Cache::remember(
            "site:tour:{$tour->id}:from:{$currency}",
            now()->addMinutes(5),
            fn () => PriceResolver::fromPrice($tour, $currency)
        );
    }
}

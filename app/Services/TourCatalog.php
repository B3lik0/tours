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

    public static function forgetStartingPrice(Tour $tour, string $currency): void
    {
        Cache::forget("site:tour:{$tour->id}:from:".strtoupper($currency));
    }

    public static function forgetAllForCurrency(string $currency): void
    {
        $currency = strtoupper($currency);

        Tour::query()->pluck('id')->each(
            fn (int $tourId) => Cache::forget("site:tour:{$tourId}:from:{$currency}")
        );
    }
}

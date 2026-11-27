<?php

namespace App\Services\Admin;

use App\Models\Tour;
use Illuminate\Validation\ValidationException;

/**
 * AVL-8: a tour can only be published when it has base prices in both
 * currencies, at least one image and at least one future departure.
 */
final class TourPublisher
{
    /**
     * @return array<int, string>
     */
    public static function missing(Tour $tour): array
    {
        $missing = [];

        $hasPrices = $tour->categories()
            ->where('active', true)
            ->whereHas('prices', fn ($query) => $query->where('moneda_codigo', 'MXN'))
            ->whereHas('prices', fn ($query) => $query->where('moneda_codigo', 'USD'))
            ->exists();

        if (! $hasPrices) {
            $missing[] = __('admin.publish.missing_prices');
        }

        if (! $tour->media()->exists()) {
            $missing[] = __('admin.publish.missing_image');
        }

        if (! $tour->departures()->where('starts_at', '>', now())->exists()) {
            $missing[] = __('admin.publish.missing_departure');
        }

        return $missing;
    }

    public static function assertPublishable(Tour $tour): void
    {
        $missing = self::missing($tour);

        if ($missing === []) {
            return;
        }

        throw ValidationException::withMessages([
            'data.estado_codigo' => __('admin.publish.blocked', ['missing' => implode(', ', $missing)]),
        ]);
    }
}

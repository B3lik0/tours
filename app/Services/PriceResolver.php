<?php

namespace App\Services;

use App\Models\CategoryPrice;
use App\Models\Departure;
use App\Models\DeparturePrice;
use App\Models\FeeAmortizationConfig;
use App\Models\ParticipantCategory;
use App\Models\Tour;

/**
 * Resolves public unit prices in minor units.
 *
 * This service is read-only. L4 (checkout) must lock the departure row when it
 * combines a price with capacity holds; pricing itself never writes.
 */
final class PriceResolver
{
    /**
     * Public price for one category on a departure, in the selected currency.
     */
    public static function unitPrice(ParticipantCategory $category, ?Departure $departure, string $currency): ?int
    {
        $currency = strtoupper($currency);
        $basePrice = self::basePrice($category, $departure, $currency);

        if ($basePrice === null) {
            return null;
        }

        return self::publicPrice($basePrice, $currency);
    }

    /**
     * Departure override when present, otherwise the category base price.
     */
    public static function basePrice(ParticipantCategory $category, ?Departure $departure, string $currency): ?int
    {
        $currency = strtoupper($currency);

        if ($departure !== null) {
            $override = DeparturePrice::query()
                ->where('departure_id', $departure->id)
                ->where('participant_category_id', $category->id)
                ->where('moneda_codigo', $currency)
                ->value('base_price');

            if ($override !== null) {
                return (int) $override;
            }
        }

        $base = CategoryPrice::query()
            ->where('participant_category_id', $category->id)
            ->where('moneda_codigo', $currency)
            ->value('base_price');

        return $base === null ? null : (int) $base;
    }

    /**
     * Apply the Stripe fee amortization for the currency to a base price.
     */
    public static function publicPrice(int $basePrice, string $currency): int
    {
        $config = FeeAmortizationConfig::query()
            ->where('moneda_codigo', strtoupper($currency))
            ->first();

        if ($config === null || $config->percentage_bp <= 0) {
            return $basePrice;
        }

        $basisPoints = min(9999, max(0, (int) $config->percentage_bp));
        $divisor = 10000 - $basisPoints;
        $numerator = $basePrice * 10000;

        return match ($config->rounding_rule) {
            'floor' => intdiv($numerator, $divisor),
            'round' => intdiv($numerator + intdiv($divisor, 2), $divisor),
            default => intdiv($numerator + $divisor - 1, $divisor),
        };
    }

    /**
     * Lowest public price of the reference category among future open departures.
     */
    public static function fromPrice(Tour $tour, string $currency): ?int
    {
        $currency = strtoupper($currency);

        $category = $tour->categories()
            ->where('active', true)
            ->where('is_reference_from', true)
            ->orderBy('position')
            ->first();

        if ($category === null) {
            return null;
        }

        $departureIds = $tour->departures()
            ->where('estado_codigo', 'abierta')
            ->where('starts_at', '>', now())
            ->pluck('id');

        if ($departureIds->isEmpty()) {
            return null;
        }

        $overrides = DeparturePrice::query()
            ->whereIn('departure_id', $departureIds)
            ->where('participant_category_id', $category->id)
            ->where('moneda_codigo', $currency)
            ->pluck('base_price', 'departure_id');

        $base = CategoryPrice::query()
            ->where('participant_category_id', $category->id)
            ->where('moneda_codigo', $currency)
            ->value('base_price');

        if ($base === null && $overrides->isEmpty()) {
            return null;
        }

        $lowest = null;

        foreach ($departureIds as $departureId) {
            $basePrice = $overrides[$departureId] ?? $base;

            if ($basePrice === null) {
                continue;
            }

            $public = self::publicPrice((int) $basePrice, $currency);
            $lowest = $lowest === null ? $public : min($lowest, $public);
        }

        return $lowest;
    }
}

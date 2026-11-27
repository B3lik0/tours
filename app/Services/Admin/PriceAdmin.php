<?php

namespace App\Services\Admin;

use App\Models\CategoryPrice;
use App\Models\Departure;
use App\Models\DeparturePrice;
use App\Models\FeeAmortizationConfig;
use App\Models\ParticipantCategory;
use App\Models\PriceHistory;
use App\Models\Tour;
use App\Services\TourCatalog;

/**
 * Persists price changes with history, audit trail and cache invalidation.
 */
final class PriceAdmin
{
    public function __construct(private AuditLogger $audit) {}

    public function setCategoryPrice(ParticipantCategory $category, string $currency, int $newBasePrice): void
    {
        $currency = strtoupper($currency);
        $price = CategoryPrice::firstOrNew([
            'participant_category_id' => $category->id,
            'moneda_codigo' => $currency,
        ]);

        $old = $price->exists ? (int) $price->base_price : null;

        if ($old === $newBasePrice) {
            return;
        }

        $price->base_price = $newBasePrice;
        $price->save();

        $this->history('category_price', $price->id, $currency, $old, $newBasePrice);
        $this->audit->log(
            'price.category.updated',
            'category_price',
            $price->id,
            ['base_price' => $old, 'moneda_codigo' => $currency],
            ['base_price' => $newBasePrice, 'moneda_codigo' => $currency],
        );

        $this->forget($category->tour, $currency);
    }

    /**
     * A null price removes the departure override and falls back to the base price.
     */
    public function setDeparturePrice(
        Departure $departure,
        ParticipantCategory $category,
        string $currency,
        ?int $newBasePrice,
    ): void {
        $currency = strtoupper($currency);
        $price = DeparturePrice::query()
            ->where('departure_id', $departure->id)
            ->where('participant_category_id', $category->id)
            ->where('moneda_codigo', $currency)
            ->first();

        $old = $price?->base_price;

        if ($newBasePrice === null) {
            if ($price === null) {
                return;
            }

            $price->delete();
        } else {
            if ($price !== null && (int) $price->base_price === $newBasePrice) {
                return;
            }

            $price = $price ?? new DeparturePrice([
                'departure_id' => $departure->id,
                'participant_category_id' => $category->id,
                'moneda_codigo' => $currency,
            ]);
            $price->base_price = $newBasePrice;
            $price->save();
        }

        $entityId = $departure->id;

        $this->history('departure_price', $entityId, $currency, $old === null ? null : (int) $old, $newBasePrice);
        $this->audit->log(
            'price.departure.updated',
            'departure_price',
            $entityId,
            ['base_price' => $old === null ? null : (int) $old, 'moneda_codigo' => $currency, 'category_id' => $category->id],
            ['base_price' => $newBasePrice, 'moneda_codigo' => $currency, 'category_id' => $category->id],
        );

        $this->forget($departure->tour, $currency);
    }

    public function updateAmortization(FeeAmortizationConfig $config, int $percentageBp, string $roundingRule): void
    {
        $oldBp = (int) $config->percentage_bp;
        $oldRule = $config->rounding_rule;

        if ($oldBp === $percentageBp && $oldRule === $roundingRule) {
            return;
        }

        $config->update([
            'percentage_bp' => $percentageBp,
            'rounding_rule' => $roundingRule,
            'updated_by' => auth()->id(),
        ]);

        $this->history('fee_amortization', $config->id, $config->moneda_codigo, $oldBp, $percentageBp);
        $this->audit->log(
            'amortization.updated',
            'fee_amortization',
            $config->id,
            ['percentage_bp' => $oldBp, 'rounding_rule' => $oldRule],
            ['percentage_bp' => $percentageBp, 'rounding_rule' => $roundingRule],
        );

        TourCatalog::forgetAllForCurrency($config->moneda_codigo);
    }

    private function history(string $entityType, int $entityId, string $currency, ?int $old, ?int $new): void
    {
        PriceHistory::create([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'moneda_codigo' => $currency,
            'old_value' => $old,
            'new_value' => $new,
            'changed_by' => auth()->id(),
            'changed_at' => now(),
        ]);
    }

    private function forget(Tour $tour, string $currency): void
    {
        TourCatalog::forgetStartingPrice($tour, $currency);
    }
}

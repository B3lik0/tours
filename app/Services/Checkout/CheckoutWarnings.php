<?php

namespace App\Services\Checkout;

use App\Services\TourContent;

/**
 * Warning list shared by the checkout page and CheckoutService so both agree
 * on which acknowledgements are mandatory.
 */
final class CheckoutWarnings
{
    /**
     * @param  array<int, array<string, mixed>>  $lines  Cart summary lines
     * @return array<int, array{key: string, text: string, amount: int|null, currency: string|null, required: bool, warning_id: int|null}>
     */
    public static function forLines(array $lines, ?string $locale = null): array
    {
        $entries = [];

        foreach ($lines as $line) {
            $tour = $line['tour'];
            $hasNational = false;

            foreach ($line['participants'] as $participant) {
                if ($participant['category']->is_national && $participant['quantity'] > 0) {
                    $hasNational = true;
                    break;
                }
            }

            $warnings = $tour->warnings()
                ->with('translations')
                ->orderBy('position')
                ->get();

            $hasNationalWarning = false;

            foreach ($warnings as $warning) {
                $isNational = $warning->tipo_advertencia_codigo === 'identificacion_nacional';
                $hasNationalWarning = $hasNationalWarning || $isNational;

                $entries[] = [
                    'key' => 'warning:'.$warning->id,
                    'text' => TourContent::warningText($warning, $locale) ?? '',
                    'amount' => $warning->amount,
                    'currency' => $warning->moneda_codigo,
                    'required' => $warning->requires_acceptance || ($hasNational && $isNational),
                    'warning_id' => $warning->id,
                ];
            }

            if ($hasNational && ! $hasNationalWarning) {
                $entries[] = [
                    'key' => 'national:'.$tour->id,
                    'text' => (string) trans('checkout.national_warning', [], $locale),
                    'amount' => null,
                    'currency' => null,
                    'required' => true,
                    'warning_id' => null,
                ];
            }
        }

        return $entries;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, string>
     */
    public static function requiredKeys(array $lines, ?string $locale = null): array
    {
        $keys = [];

        foreach (self::forLines($lines, $locale) as $warning) {
            if ($warning['required']) {
                $keys[] = $warning['key'];
            }
        }

        return $keys;
    }
}

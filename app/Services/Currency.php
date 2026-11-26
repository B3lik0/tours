<?php

namespace App\Services;

final class Currency
{
    public const DEFAULT = 'MXN';

    public const SUPPORTED = ['MXN', 'USD'];

    public static function isValid(string $currency): bool
    {
        return in_array(strtoupper($currency), self::SUPPORTED, true);
    }

    public static function current(): string
    {
        $currency = session()->get('currency');

        if (! is_string($currency) || ! self::isValid($currency)) {
            $currency = request()->cookie('currency');
        }

        return is_string($currency) && self::isValid($currency)
            ? strtoupper($currency)
            : self::DEFAULT;
    }

    public static function format(int $amountInMinorUnits, string $currency): string
    {
        return number_format($amountInMinorUnits / 100, 2, '.', ',').' '.strtoupper($currency);
    }
}

<?php

namespace App\Services\Account;

/**
 * Normalizes and validates customer phone numbers. The account stores a
 * compact form (leading "+" plus digits); separators are only for display.
 */
final class PhoneNumber
{
    public const MIN_DIGITS = 7;

    public const MAX_DIGITS = 20;

    public static function normalize(?string $phone): ?string
    {
        $phone = trim((string) $phone);

        if ($phone === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === '' || $digits === null) {
            return null;
        }

        return str_starts_with($phone, '+') ? '+'.$digits : $digits;
    }

    public static function isValid(?string $phone): bool
    {
        $phone = trim((string) $phone);

        if ($phone === '' || preg_match('/^\+?[0-9\s()\-]+$/', $phone) !== 1) {
            return false;
        }

        $digits = strlen((string) preg_replace('/\D+/', '', $phone));

        return $digits >= self::MIN_DIGITS && $digits <= self::MAX_DIGITS;
    }
}

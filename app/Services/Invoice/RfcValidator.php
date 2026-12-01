<?php

namespace App\Services\Invoice;

/**
 * Structural RFC check (FAC-5) without calling the SAT: uppercase format and
 * the embedded YYMMDD date. The RFC carries no century, so a date that exists
 * in either plausible century is accepted.
 */
final class RfcValidator
{
    private const LEGAL_ENTITY = '/^[A-ZÑ&]{3}[0-9]{6}[A-Z0-9]{3}$/u';

    private const NATURAL_PERSON = '/^[A-ZÑ&]{4}[0-9]{6}[A-Z0-9]{3}$/u';

    public static function normalize(string $rfc): string
    {
        return mb_strtoupper(trim($rfc));
    }

    public static function isValid(string $rfc): bool
    {
        $rfc = self::normalize($rfc);

        if (preg_match(self::LEGAL_ENTITY, $rfc) === 1) {
            return self::dateIsValid(mb_substr($rfc, 3, 6));
        }

        if (preg_match(self::NATURAL_PERSON, $rfc) === 1) {
            return self::dateIsValid(mb_substr($rfc, 4, 6));
        }

        return false;
    }

    private static function dateIsValid(string $digits): bool
    {
        $year = (int) substr($digits, 0, 2);
        $month = (int) substr($digits, 2, 2);
        $day = (int) substr($digits, 4, 2);

        if ($month < 1 || $month > 12 || $day < 1) {
            return false;
        }

        return checkdate($month, $day, 1900 + $year) || checkdate($month, $day, 2000 + $year);
    }
}

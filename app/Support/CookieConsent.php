<?php

namespace App\Support;

use Illuminate\Http\Request;

final class CookieConsent
{
    public const COOKIE = 'cookie_notice';

    public const LIFETIME_MINUTES = 60 * 24 * 365;

    public static function acknowledged(Request $request): bool
    {
        return $request->cookie(self::COOKIE) === '1';
    }
}

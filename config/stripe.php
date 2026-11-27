<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Stripe API version
    |--------------------------------------------------------------------------
    |
    | Pinned to the version bundled with stripe/stripe-php. Keeping it
    | explicit avoids behavior changes when the SDK is upgraded.
    |
    */
    'api_version' => '2026-11-18.endive',

    /*
    |--------------------------------------------------------------------------
    | Checkout session lifetime
    |--------------------------------------------------------------------------
    |
    | Stripe requires expires_at to be at least 30 minutes in the future.
    | Capacity holds last 35 minutes, so the session gets 30 minutes plus a
    | small margin to account for clock and network latency.
    |
    */
    'session_minutes' => 30,

    'session_margin_seconds' => 30,

    'hold_minutes' => 35,
];

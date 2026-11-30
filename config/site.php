<?php

return [
    'contact' => [
        'email' => env('SITE_CONTACT_EMAIL', ''),
        'phone' => env('SITE_CONTACT_PHONE', ''),
        'whatsapp' => env('SITE_CONTACT_WHATSAPP', ''),
    ],
    'social' => [
        'facebook' => env('SITE_FACEBOOK_URL', ''),
        'instagram' => env('SITE_INSTAGRAM_URL', ''),
    ],
    'billing_email' => env('SITE_BILLING_EMAIL', ''),
];

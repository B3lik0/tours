<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\StripeServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    StripeServiceProvider::class,
];

<?php

namespace App\Providers;

use App\Services\Stripe\FakeStripeGateway;
use App\Services\Stripe\StripeGateway;
use App\Services\Stripe\StripeSdkGateway;
use Illuminate\Support\ServiceProvider;

class StripeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FakeStripeGateway::class);

        $this->app->singleton(StripeGateway::class, function ($app) {
            return $app->environment('testing')
                ? $app->make(FakeStripeGateway::class)
                : new StripeSdkGateway;
        });
    }
}

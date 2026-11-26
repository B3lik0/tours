<?php

namespace App\Providers;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        URL::defaults(['locale' => config('app.locale')]);

        Authenticate::redirectUsing(function (Request $request): string {
            $locale = $request->route('locale');

            if (! in_array($locale, ['es', 'en'], true)) {
                $locale = config('app.locale');
            }

            return route('login', ['locale' => $locale]);
        });
    }
}

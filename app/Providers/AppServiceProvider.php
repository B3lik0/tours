<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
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

        // Reject an inactive account on every customer-site request; the admin
        // panel enforces the same through canAccessPanel().
        Route::pushMiddlewareToGroup('web', EnsureUserIsActive::class);

        Authenticate::redirectUsing(function (Request $request): string {
            $locale = $request->route('locale');

            if (! in_array($locale, ['es', 'en'], true)) {
                $locale = config('app.locale');
            }

            return route('login', ['locale' => $locale]);
        });
    }
}

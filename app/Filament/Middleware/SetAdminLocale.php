<?php

namespace App\Filament\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $requested = $request->query('admin_locale');

        if (in_array($requested, ['es', 'en'], true)) {
            $request->session()->put('admin_locale', $requested);
        }

        $locale = $request->session()->get('admin_locale');

        if (in_array($locale, ['es', 'en'], true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}

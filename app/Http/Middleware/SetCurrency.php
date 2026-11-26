<?php

namespace App\Http\Middleware;

use App\Services\Currency;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrency
{
    public function handle(Request $request, Closure $next): Response
    {
        $currency = $request->session()->get('currency');

        if (! is_string($currency) || ! Currency::isValid($currency)) {
            $currency = $request->cookie('currency');
        }

        $currency = is_string($currency) && Currency::isValid($currency)
            ? strtoupper($currency)
            : Currency::DEFAULT;

        $request->session()->put('currency', $currency);

        return $next($request);
    }
}

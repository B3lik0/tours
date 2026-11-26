<?php

namespace App\Http\Controllers;

use App\Services\Cart;
use App\Services\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class CurrencyController extends Controller
{
    public function __invoke(Request $request, string $locale, string $currency): RedirectResponse
    {
        if (! Currency::isValid($currency)) {
            abort(404);
        }

        $currency = strtoupper($currency);

        $request->session()->put('currency', $currency);
        Cookie::queue('currency', $currency, 60 * 24 * 365);

        app(Cart::class)->switchCurrency($currency);

        return redirect()->back(302, [], url('/'.$locale));
    }
}

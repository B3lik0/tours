<?php

use App\Http\Controllers\BookingCalendarController;
use App\Http\Controllers\BookingInvoiceController;
use App\Http\Controllers\BookingVoucherController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\TourController;
use App\Livewire\Checkout\Page as CheckoutPage;
use App\Livewire\Checkout\Success as CheckoutSuccess;
use App\Support\CookieConsent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Route;

Route::post('stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

Route::post('cookie-notice', function (Request $request) {
    Cookie::queue(Cookie::make(
        CookieConsent::COOKIE,
        '1',
        CookieConsent::LIFETIME_MINUTES,
        '/',
        null,
        $request->isSecure(),
        true,
        false,
        'lax',
    ));

    return back();
})->name('cookie-notice.ack');
Route::get('health/{token}', HealthController::class)->name('health');

Route::get('/', function (Request $request) {
    $locale = 'es';
    $acceptLanguage = trim((string) $request->headers->get('Accept-Language'));

    if ($acceptLanguage !== '') {
        $locale = $request->getPreferredLanguage(['es', 'en']) === 'en' ? 'en' : 'es';
    }

    return redirect('/'.$locale);
});

Route::prefix('{locale}')
    ->where(['locale' => 'es|en'])
    ->group(function () {
        Route::get('/', HomeController::class)->name('home');

        Route::get('tours/{slug}', [TourController::class, 'show'])->name('tour');

        Route::view('cart', 'cart')->name('cart');
        Route::get('checkout', CheckoutPage::class)->name('checkout');
        Route::get('checkout/success/{token}', CheckoutSuccess::class)->name('checkout.success');
        Route::get('booking/{token}/calendar.ics', BookingCalendarController::class)
            ->middleware('throttle:30,1')
            ->name('booking.calendar');
        Route::get('booking/{token}/voucher.pdf', BookingVoucherController::class)
            ->middleware('throttle:20,1')
            ->name('booking.voucher');
        Route::get('booking/{token}/invoice', BookingInvoiceController::class)
            ->middleware('throttle:20,1')
            ->name('booking.invoice');

        Route::get('contact', [PageController::class, 'contact'])->name('contact');

        Route::get('currency/{currency}', CurrencyController::class)
            ->whereIn('currency', ['MXN', 'USD'])
            ->name('currency.switch');

        Route::get('{page}', [PageController::class, 'legal'])
            ->whereIn('page', ['terms', 'privacy', 'cookies'])
            ->name('legal');
    });

require __DIR__.'/auth.php';

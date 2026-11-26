<?php

use App\Http\Middleware\SetAuthLocale;
use App\Livewire\Account\Index as AccountIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\VerifyEmail;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

Route::prefix('{locale}')
    ->whereIn('locale', ['es', 'en'])
    ->middleware(SetAuthLocale::class)
    ->group(function () {
        Route::middleware('guest')->group(function () {
            Route::get('login', Login::class)->name('login');
            Route::get('register', Register::class)->name('register');
        });

        Route::get('email/verify', VerifyEmail::class)
            ->middleware('auth')
            ->name('verification.notice');

        Route::get('email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
            $request->fulfill();

            return redirect()->route('account', ['locale' => app()->getLocale()]);
        })->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');

        Route::post('email/verification-notification', function (Request $request) {
            $throttleKey = 'verification-send|'.$request->user()->getKey();

            if (RateLimiter::tooManyAttempts($throttleKey, 6)) {
                return back()->withErrors([
                    'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
                ]);
            }

            RateLimiter::hit($throttleKey, 60);

            if ($request->user()->hasVerifiedEmail()) {
                return redirect()->route('account', ['locale' => app()->getLocale()]);
            }

            $request->user()->sendEmailVerificationNotification();

            return back()->with('status', __('auth.verification_sent'));
        })->middleware('auth')->name('verification.send');

        Route::get('account', AccountIndex::class)
            ->middleware(['auth', 'verified'])
            ->name('account');

        Route::post('logout', function (Request $request) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login', ['locale' => app()->getLocale()]);
        })->middleware('auth')->name('logout');
    });

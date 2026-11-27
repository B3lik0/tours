<?php

use App\Http\Middleware\SetAuthLocale;
use App\Livewire\Account\Booking as AccountBooking;
use App\Livewire\Account\Index as AccountIndex;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifyEmail;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

Route::prefix('{locale}')
    ->whereIn('locale', ['es', 'en'])
    ->middleware(SetAuthLocale::class)
    ->group(function () {
        Route::middleware('guest')->group(function () {
            Route::get('login', Login::class)->name('login');
            Route::get('register', Register::class)->name('register');

            Route::get('forgot-password', ForgotPassword::class)->name('password.request');
            Route::post('forgot-password', function (Request $request) {
                $throttleKey = 'password-email|'.$request->ip();

                if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
                    return back()->withErrors([
                        'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
                    ]);
                }

                RateLimiter::hit($throttleKey, 60);

                $request->validate([
                    'email' => ['required', 'string', 'email'],
                ]);

                Password::sendResetLink($request->only('email'));

                // Always the same response so the form never reveals whether an account exists.
                return back()->with('status', __('passwords.sent'));
            })->name('password.email');

            Route::get('reset-password/{token}', ResetPassword::class)->name('password.reset');
            Route::post('reset-password', function (Request $request) {
                $request->validate([
                    'token' => ['required', 'string'],
                    'email' => ['required', 'string', 'email'],
                    'password' => ['required', 'string', PasswordRule::min(10), 'confirmed'],
                ]);

                $status = Password::reset(
                    $request->only('email', 'password', 'password_confirmation', 'token'),
                    function (User $user, string $password) {
                        $user->forceFill([
                            'password' => $password,
                            'remember_token' => Str::random(60),
                        ])->save();

                        event(new PasswordReset($user));
                    }
                );

                if ($status === Password::PASSWORD_RESET) {
                    return redirect()
                        ->route('login', ['locale' => app()->getLocale()])
                        ->with('status', __('passwords.reset'));
                }

                return back()->withErrors(['email' => __($status)]);
            })->name('password.update');
        });

        Route::get('email/verify', VerifyEmail::class)
            ->middleware('auth')
            ->name('verification.notice');

        Route::get('email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
            $request->fulfill();

            return redirect()->route('home', ['locale' => app()->getLocale()]);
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
                return redirect()->route('home', ['locale' => app()->getLocale()]);
            }

            $request->user()->sendEmailVerificationNotification();

            return back()->with('status', __('auth.verification_sent'));
        })->middleware('auth')->name('verification.send');

        Route::get('account', AccountIndex::class)
            ->middleware(['auth', 'verified'])
            ->name('account');

        Route::get('account/bookings/{bookingCode}', AccountBooking::class)
            ->middleware(['auth', 'verified'])
            ->name('account.booking');

        Route::post('logout', function (Request $request) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login', ['locale' => app()->getLocale()]);
        })->middleware('auth')->name('logout');
    });

<?php

namespace App\Livewire\Auth;

use App\Livewire\Auth\Concerns\UsesLocale;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.auth')]
class Login extends Component
{
    use UsesLocale;

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function mount(string $locale): void
    {
        $this->locale = $locale;
        $this->applyLocale();
    }

    public function login(): void
    {
        $this->applyLocale();

        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $this->ensureIsNotRateLimited();

        if (! Auth::attempt(
            ['email' => $this->email, 'password' => $this->password, 'activo' => true],
            $this->remember
        )) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        session()->regenerate();

        // The admin panel shares this session; never send a customer back to its intended /admin URL.
        if (str_starts_with(parse_url((string) session('url.intended'), PHP_URL_PATH) ?? '', '/admin')) {
            session()->forget('url.intended');
        }

        $this->redirectIntended(route('home', ['locale' => $this->locale]));
    }

    protected function ensureIsNotRateLimited(): void
    {
        $key = $this->throttleKey();

        if (! RateLimiter::tooManyAttempts($key, 5)) {
            return;
        }

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
        ]);
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}

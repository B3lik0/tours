<?php

namespace App\Livewire\Auth;

use App\Livewire\Auth\Concerns\UsesLocale;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.auth')]
class Register extends Component
{
    use UsesLocale;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $terms = false;

    public function mount(string $locale): void
    {
        $this->locale = $locale;
        $this->applyLocale();
    }

    public function register(): void
    {
        $this->applyLocale();

        $throttleKey = 'register|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->addError('email', __('auth.throttle', [
                'seconds' => RateLimiter::availableIn($throttleKey),
            ]));

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(10), 'confirmed'],
            'terms' => ['accepted'],
        ]);

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'rol_id' => 'customer',
            'language' => $this->locale,
            'activo' => true,
        ]);

        event(new Registered($user));

        Auth::login($user);
        session()->regenerate();

        $this->redirectRoute('verification.notice', ['locale' => $this->locale]);
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}

<?php

namespace App\Livewire\Account;

use App\Livewire\Auth\Concerns\UsesLocale;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.auth')]
class Index extends Component
{
    use UsesLocale;

    public string $name = '';

    public string $language = 'es';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $status = '';

    public function mount(string $locale): void
    {
        $this->locale = $locale;
        $this->applyLocale();

        $user = Auth::user();
        $this->name = $user->name;
        $this->language = $user->language ?: 'es';
    }

    public function updateProfile(): void
    {
        $this->applyLocale();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'language' => ['required', Rule::in(['es', 'en'])],
        ]);

        Auth::user()->update([
            'name' => $data['name'],
            'language' => $data['language'],
        ]);

        $this->status = __('account.profile_updated');
    }

    public function updatePassword(): void
    {
        $this->applyLocale();

        $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::min(10), 'confirmed'],
        ]);

        Auth::user()->update(['password' => $this->password]);

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->status = __('account.password_updated');
    }

    public function render()
    {
        return view('livewire.account.index');
    }
}

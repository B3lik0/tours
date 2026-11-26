<?php

namespace App\Livewire\Auth;

use App\Livewire\Auth\Concerns\UsesLocale;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.auth')]
class ResetPassword extends Component
{
    use UsesLocale;

    public string $token = '';

    public string $email = '';

    public function mount(string $locale, string $token): void
    {
        $this->locale = $locale;
        $this->token = $token;
        $this->email = (string) request()->query('email', '');
        $this->applyLocale();
    }

    public function render()
    {
        return view('livewire.auth.reset-password');
    }
}

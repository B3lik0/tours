<?php

namespace App\Livewire\Auth;

use App\Livewire\Auth\Concerns\UsesLocale;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.auth')]
class ForgotPassword extends Component
{
    use UsesLocale;

    public function mount(string $locale): void
    {
        $this->locale = $locale;
        $this->applyLocale();
    }

    public function render()
    {
        return view('livewire.auth.forgot-password');
    }
}

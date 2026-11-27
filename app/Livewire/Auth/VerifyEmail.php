<?php

namespace App\Livewire\Auth;

use App\Livewire\Auth\Concerns\UsesLocale;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.auth')]
class VerifyEmail extends Component
{
    use UsesLocale;

    public function mount(string $locale): void
    {
        $this->locale = $locale;
        $this->applyLocale();

        if (auth()->user()?->hasVerifiedEmail()) {
            $this->redirectRoute('home', ['locale' => $locale]);

            return;
        }
    }

    public function render()
    {
        return view('livewire.auth.verify-email');
    }
}

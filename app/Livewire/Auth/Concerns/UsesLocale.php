<?php

namespace App\Livewire\Auth\Concerns;

use Illuminate\Support\Facades\App;
use Livewire\Attributes\Locked;

trait UsesLocale
{
    #[Locked]
    public string $locale = 'es';

    protected function applyLocale(): void
    {
        App::setLocale($this->locale);
    }
}

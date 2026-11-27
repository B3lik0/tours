<?php

namespace App\Livewire;

use App\Services\Cart;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class CartBadge extends Component
{
    #[On('cart-updated')]
    public function refresh(): void
    {
        // The render method reads the session cart again.
    }

    public function render(): View
    {
        return view('livewire.cart-badge', [
            'count' => app(Cart::class)->count(),
        ]);
    }
}

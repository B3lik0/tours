<?php

namespace App\Livewire;

use App\Services\Cart;
use App\Services\Currency;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class CartPage extends Component
{
    public function increment(int $departureId, int $categoryId): void
    {
        $this->changeQuantity($departureId, $categoryId, 1);
    }

    public function decrement(int $departureId, int $categoryId): void
    {
        $this->changeQuantity($departureId, $categoryId, -1);
    }

    public function remove(int $departureId): void
    {
        app(Cart::class)->remove($departureId);
        $this->dispatch('cart-updated');
    }

    public function clear(): void
    {
        app(Cart::class)->clear();
        $this->dispatch('cart-updated');
    }

    public function render(): View
    {
        return view('livewire.cart-page', [
            'cart' => app(Cart::class)->summary(Currency::current()),
        ]);
    }

    private function changeQuantity(int $departureId, int $categoryId, int $delta): void
    {
        $cart = app(Cart::class);
        $summary = $cart->summary(Currency::current());

        foreach ($summary['lines'] as $line) {
            if ($line['departure']->id !== $departureId) {
                continue;
            }

            $participants = [];

            foreach ($line['participants'] as $participant) {
                $participants[$participant['category']->id] = $participant['quantity'];
            }

            $participants[$categoryId] = max(
                0,
                (int) ($participants[$categoryId] ?? 0) + $delta
            );

            $cart->update(
                $departureId,
                array_filter($participants, fn (int $quantity) => $quantity > 0)
            );

            $this->dispatch('cart-updated');

            return;
        }
    }
}

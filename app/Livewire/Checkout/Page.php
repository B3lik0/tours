<?php

namespace App\Livewire\Checkout;

use App\Services\Cart;
use App\Services\Checkout\CheckoutException;
use App\Services\Checkout\CheckoutService;
use App\Services\Checkout\CheckoutWarnings;
use App\Services\Checkout\TicketData;
use App\Services\Currency;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Page extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public bool $terms = false;

    /** @var array<int, string> */
    public array $acceptedWarnings = [];

    public function mount(): void
    {
        $cart = app(Cart::class)->summary(Currency::current());

        if ($cart['count'] === 0) {
            $this->redirect(route('cart', ['locale' => app()->getLocale()]));

            return;
        }

        if (auth()->check()) {
            $user = auth()->user();
            $this->name = (string) $user->name;
            $this->email = (string) $user->email;
        }
    }

    public function submit(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'terms' => ['accepted'],
        ]);

        $cart = app(Cart::class)->summary(Currency::current());
        $requiredKeys = CheckoutWarnings::requiredKeys($cart['lines']);

        if (array_diff($requiredKeys, $this->acceptedWarnings) !== []) {
            $this->addError('acceptedWarnings', __('checkout.errors.warnings'));

            return;
        }

        try {
            $start = app(CheckoutService::class)->start([
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
                'terms' => $this->terms,
                'accepted_warnings' => $this->acceptedWarnings,
                'locale' => app()->getLocale(),
            ], auth()->user(), request()->ip());
        } catch (CheckoutException $exception) {
            $this->addError('checkout', $exception->getMessage());

            return;
        }

        $this->redirect($start->redirectUrl);
    }

    public function render(): View
    {
        $cart = app(Cart::class)->summary(Currency::current());

        return view('livewire.checkout.page', [
            'cart' => $cart,
            'warnings' => CheckoutWarnings::forLines($cart['lines']),
            'ticket' => TicketData::fromCart($cart, $this->name, $this->email),
        ]);
    }
}

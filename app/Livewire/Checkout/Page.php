<?php

namespace App\Livewire\Checkout;

use App\Models\User;
use App\Services\Account\PhoneNumber;
use App\Services\Analytics\Analytics;
use App\Services\Cart;
use App\Services\Checkout\CheckoutException;
use App\Services\Checkout\CheckoutService;
use App\Services\Checkout\CheckoutWarnings;
use App\Services\Checkout\TicketData;
use App\Services\Currency;
use Closure;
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

    /** Whether the signed-in customer has a phone stored on the account. */
    public bool $accountHasPhone = false;

    /** Show the editable phone field instead of the read-only account line. */
    public bool $editingPhone = false;

    /** Opt-in to replace the phone stored on the account while editing. */
    public bool $savePhoneToAccount = false;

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

            if (filled($user->phone)) {
                $this->accountHasPhone = true;
                $this->phone = (string) $user->phone;
            } else {
                $this->editingPhone = true;
            }
        }
    }

    public function editPhone(): void
    {
        $this->editingPhone = true;
    }

    public function submit(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => $this->phoneRules(),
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

        if (auth()->check()) {
            $this->storePhoneOnAccount(auth()->user());
        }

        app(Analytics::class)->record(Analytics::CHECKOUT_START, [
            'tour_id' => $cart['lines'][0]['tour']->id ?? null,
            'locale' => app()->getLocale(),
            'moneda_codigo' => $cart['currency'],
        ]);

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

    /**
     * @return list<string|Closure>
     */
    private function phoneRules(): array
    {
        $rules = ['required', 'string', 'max:30'];

        if (auth()->check()) {
            $rules[] = function (string $attribute, mixed $value, Closure $fail): void {
                if (! PhoneNumber::isValid((string) $value)) {
                    $fail(__('checkout.errors.phone'));
                }
            };
        }

        return $rules;
    }

    private function storePhoneOnAccount(User $user): void
    {
        $normalized = PhoneNumber::normalize($this->phone);

        if ($normalized === null) {
            return;
        }

        if (! $this->accountHasPhone) {
            $user->update(['phone' => $normalized]);

            return;
        }

        if ($this->editingPhone && $this->savePhoneToAccount) {
            $user->update(['phone' => $normalized]);
        }
    }
}

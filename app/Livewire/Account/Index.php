<?php

namespace App\Livewire\Account;

use App\Livewire\Auth\Concerns\UsesLocale;
use App\Models\Order;
use App\Services\Account\Bookings;
use App\Services\Account\PhoneNumber;
use App\Services\Checkout\TicketData;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use UsesLocale;
    use WithPagination;

    public string $name = '';

    public string $phone = '';

    public string $language = 'es';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $status = '';

    public bool $showPasswordModal = false;

    public function mount(string $locale): void
    {
        $this->locale = $locale;
        $this->applyLocale();

        $user = Auth::user();
        $this->name = $user->name;
        $this->phone = (string) ($user->phone ?? '');
        $this->language = $user->language ?: 'es';

        Bookings::linkGuestOrders($user);
    }

    public function updateProfile(): void
    {
        $this->applyLocale();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'language' => ['required', Rule::in(['es', 'en'])],
            'phone' => $this->phoneRules(),
        ]);

        $phone = PhoneNumber::normalize($data['phone']);

        Auth::user()->update([
            'name' => $data['name'],
            'language' => $data['language'],
            'phone' => $phone,
        ]);

        $this->phone = (string) ($phone ?? '');
        $this->status = __('account.profile_updated');
    }

    public function openPasswordModal(): void
    {
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->resetValidation();
        $this->showPasswordModal = true;
    }

    public function closePasswordModal(): void
    {
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->resetValidation();
        $this->showPasswordModal = false;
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
        $this->showPasswordModal = false;
        $this->status = __('account.password_updated');
    }

    public function render(): View
    {
        $bookings = Bookings::forUser(Auth::user());

        $tickets = [];

        foreach (Bookings::group($bookings->getCollection()) as $group => $orders) {
            $tickets[$group] = array_map(
                fn (Order $order) => TicketData::fromOrder($order, $this->locale),
                $orders
            );
        }

        return view('livewire.account.index', [
            'bookings' => $bookings,
            'bookingGroups' => $tickets,
        ]);
    }

    /**
     * @return list<string|Closure>
     */
    private function phoneRules(): array
    {
        return [
            'nullable',
            'string',
            'max:30',
            function (string $attribute, mixed $value, Closure $fail): void {
                if ($value === null || trim((string) $value) === '') {
                    return;
                }

                if (! PhoneNumber::isValid((string) $value)) {
                    $fail(__('account.phone_invalid'));
                }
            },
        ];
    }
}

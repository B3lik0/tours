<?php

namespace App\Livewire\Account;

use App\Livewire\Auth\Concerns\UsesLocale;
use App\Models\Order;
use App\Services\Account\Bookings;
use App\Services\Checkout\TicketData;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Booking extends Component
{
    use UsesLocale;

    #[Locked]
    public string $bookingCode = '';

    public function mount(string $locale, string $bookingCode): void
    {
        $this->locale = $locale;
        $this->applyLocale();

        Bookings::linkGuestOrders(auth()->user());

        // Scope the lookup to the signed-in customer: any other order is a 404,
        // so the page never reveals that a booking code exists.
        Order::query()
            ->where('user_id', auth()->id())
            ->where('booking_code', $bookingCode)
            ->firstOrFail();

        $this->bookingCode = $bookingCode;
    }

    public function render(): View
    {
        $order = Order::query()
            ->where('user_id', auth()->id())
            ->where('booking_code', $this->bookingCode)
            ->firstOrFail();

        return view('livewire.account.booking', [
            'ticket' => TicketData::fromOrder($order, $this->locale),
        ]);
    }
}

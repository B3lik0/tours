<?php

namespace App\Livewire\Checkout;

use App\Models\Order;
use App\Services\Cart;
use App\Services\Checkout\OrderConfirmation;
use App\Services\Checkout\OrderExpiration;
use App\Services\Checkout\TicketData;
use App\Services\Stripe\StripeGateway;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.app')]
class Success extends Component
{
    public Order $order;

    public function mount(string $token): void
    {
        $this->order = Order::query()->where('public_token', $token)->firstOrFail();

        if ($this->order->estado_codigo === 'pendiente' && $this->order->stripe_session_id !== null) {
            $this->verifyWithStripe();
        }

        // The webhook runs outside the browser session, so the cart can only be
        // emptied here, once the order is confirmed (checkout takes the whole cart).
        if ($this->order->estado_codigo === 'confirmada') {
            app(Cart::class)->clear();
        }

        $this->order->loadMissing([
            'items.lines.category.translations',
            'items.departure.tour.translations',
            'items.departure.tour.warnings.translations',
            'payments',
        ]);
    }

    public function render(): View
    {
        return view('livewire.checkout.success', [
            'ticket' => TicketData::fromOrder($this->order, app()->getLocale()),
        ]);
    }

    /**
     * PAY-2: the redirect alone never confirms the booking; the session is
     * always retrieved from the API and the shared idempotent path is used.
     */
    private function verifyWithStripe(): void
    {
        try {
            $session = app(StripeGateway::class)->retrieveSession((string) $this->order->stripe_session_id);

            if ($session->isPaid()) {
                app(OrderConfirmation::class)->handlePaidSession($this->order, $session);
            } elseif ($session->isExpired()) {
                app(OrderExpiration::class)->expire($this->order);
            }
        } catch (Throwable $exception) {
            Log::warning('Could not verify the Stripe session from the success page', [
                'order_id' => $this->order->id,
                'exception' => $exception,
            ]);
        }

        $this->order->refresh();
    }
}

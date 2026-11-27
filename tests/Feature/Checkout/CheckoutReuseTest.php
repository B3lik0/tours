<?php

namespace Tests\Feature\Checkout;

use App\Models\CapacityHold;
use App\Models\Order;
use App\Services\Cart;

class CheckoutReuseTest extends CheckoutTestCase
{
    public function test_a_pending_order_with_the_same_selection_is_reused(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 2]);

        $first = $this->startCheckout();
        $second = $this->startCheckout();

        $this->assertSame($first->order->id, $second->order->id);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, CapacityHold::query()->count());
        $this->assertCount(2, $this->stripe->createdSessions);
        $this->assertSame(['cs_test_1'], $this->stripe->expiredSessions);
        $this->assertSame('cs_test_2', $second->order->fresh()->stripe_session_id);
        $this->assertSame('https://checkout.stripe.test/cs_test_2', $second->redirectUrl);
    }

    public function test_an_order_with_expired_holds_is_not_reused(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $first = $this->startCheckout();

        CapacityHold::query()
            ->where('order_id', $first->order->id)
            ->update(['expires_at' => now()->subMinute()]);

        $second = $this->startCheckout();

        $this->assertNotSame($first->order->id, $second->order->id);
        $this->assertSame(2, Order::query()->count());
    }

    public function test_starting_checkout_is_rate_limited_per_ip(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        for ($i = 0; $i < 10; $i++) {
            $this->startCheckout(['email' => "traveler{$i}@example.com"]);
        }

        $this->assertCheckoutFails('Demasiados intentos', ['email' => 'traveler10@example.com']);
    }

    public function test_starting_checkout_is_rate_limited_per_email(): void
    {
        $tour = $this->tour();
        $adult = $this->adult($tour);
        $departures = $tour->departures()
            ->where('starts_at', '>', now()->addHours($tour->booking_cutoff_hours))
            ->whereDoesntHave('prices')
            ->orderBy('starts_at')
            ->limit(11)
            ->get();

        $this->assertCount(11, $departures);

        foreach ($departures->take(10) as $index => $departure) {
            app(Cart::class)->clear();
            $this->addCart($departure, [$adult->id => 1]);
            $this->startCheckout(['email' => 'same@example.com'], '10.0.0.'.$index);
        }

        app(Cart::class)->clear();
        $this->addCart($departures->last(), [$adult->id => 1]);

        $this->assertCheckoutFails('Demasiados intentos', ['email' => 'same@example.com'], '10.0.0.200');
    }
}

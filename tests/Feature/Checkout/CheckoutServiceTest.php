<?php

namespace Tests\Feature\Checkout;

use App\Models\CapacityHold;
use App\Models\CategoryPrice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Cart;

class CheckoutServiceTest extends CheckoutTestCase
{
    public function test_start_checkout_creates_order_items_lines_holds_and_warning_copies(): void
    {
        $departure = $this->departure();
        $tour = $departure->tour;
        $adult = $this->adult($tour);
        $child = $this->child($tour);

        $this->addCart($departure, [$adult->id => 2, $child->id => 1]);

        $start = $this->startCheckout();

        $order = $start->order->fresh(['items.lines', 'holds', 'warningAcks']);

        $this->assertSame('pendiente', $order->estado_codigo);
        $this->assertSame(390000, $order->total);
        $this->assertSame('MXN', $order->moneda_codigo);
        $this->assertSame('Ana Traveler', $order->contact_name);
        $this->assertSame('ana@example.com', $order->contact_email);
        $this->assertSame('+52 998 123 4567', $order->contact_phone);
        $this->assertNotNull($order->terms_accepted_at);
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{8}$/', $order->booking_code);
        $this->assertGreaterThanOrEqual(40, strlen($order->public_token));
        $this->assertSame('cs_test_1', $order->stripe_session_id);
        $this->assertSame('https://checkout.stripe.test/cs_test_1', $start->redirectUrl);

        $this->assertSame(1, $order->items->count());
        $item = $order->items->first();
        $this->assertSame($departure->id, $item->departure_id);
        $this->assertSame('pendiente', $item->estado_codigo);
        $this->assertSame(390000, $item->subtotal);

        $lines = $item->lines->keyBy('name');
        $this->assertCount(2, $lines);
        $this->assertSame(2, $lines['Adulto (12+)']->quantity);
        $this->assertSame(150000, $lines['Adulto (12+)']->base_price);
        $this->assertSame(150000, $lines['Adulto (12+)']->public_price);
        $this->assertSame(90000, $lines['Niño (3-11)']->public_price);

        $this->assertCount(1, $order->holds);
        $this->assertSame(3, $order->holds->first()->people);
        $this->assertTrue(
            $order->holds->first()->expires_at->between(
                now()->addMinutes(34),
                now()->addMinutes(36)
            )
        );

        $this->assertCount(1, $order->warningAcks);
        $this->assertStringContainsString('identificación oficial', $order->warningAcks->first()->copied_text);
        $this->assertNotNull($order->warningAcks->first()->accepted_at);
    }

    public function test_totals_and_prices_always_come_from_the_database(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        $this->addCart($departure, [$adult->id => 1]);

        CategoryPrice::query()
            ->where('participant_category_id', $adult->id)
            ->where('moneda_codigo', 'MXN')
            ->update(['base_price' => 200000]);

        // Simulate a client that claims it already saw the new price.
        $lines = session('cart.lines');
        $lines[0]['seen_unit_prices'][(string) $adult->id] = 200000;
        session()->put('cart.lines', $lines);

        $start = $this->startCheckout([
            'total' => 1,
            'unit_price' => 1,
        ]);

        $order = $start->order->fresh('lines');

        $this->assertSame(200000, $order->total);
        $this->assertSame(200000, $order->lines->first()->public_price);
    }

    public function test_a_price_change_blocks_checkout(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        $this->addCart($departure, [$adult->id => 1]);

        CategoryPrice::query()
            ->where('participant_category_id', $adult->id)
            ->where('moneda_codigo', 'MXN')
            ->update(['base_price' => 200000]);

        $this->assertCheckoutFails('Los precios cambiaron');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, CapacityHold::query()->count());
    }

    public function test_closed_departures_and_past_cutoffs_are_rejected(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $departure->update(['estado_codigo' => 'cerrada']);
        $this->assertCheckoutFails('ya no está disponible');

        $departure->update(['estado_codigo' => 'abierta', 'starts_at' => now()->addHour()]);
        $this->assertCheckoutFails('ya no está disponible');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_over_capacity_is_rejected(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 2]);
        $departure->update(['capacity' => 1]);

        $this->assertCheckoutFails('ya no está disponible');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, CapacityHold::query()->count());
    }

    public function test_min_max_people_and_adult_rules_are_enforced(): void
    {
        $departure = $this->departure();
        $tour = $departure->tour;
        $adult = $this->adult($tour);
        $child = $this->child($tour);

        $tour->update(['max_people' => 2]);
        $this->addCart($departure, [$adult->id => 3]);
        $this->assertCheckoutFails('como máximo 2');

        app(Cart::class)->clear();
        $tour->update(['max_people' => 10, 'min_people' => 3]);
        $this->addCart($departure, [$adult->id => 1]);
        $this->assertCheckoutFails('al menos 3');

        app(Cart::class)->clear();
        $tour->update(['min_people' => 1, 'requires_adult' => true]);
        $this->addCart($departure, [$child->id => 2]);
        $this->assertCheckoutFails('al menos un adulto');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_two_sequential_checkouts_competing_for_the_last_spots(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $departure->update(['capacity' => 2]);

        $this->addCart($departure, [$adult->id => 2]);

        $start = $this->startCheckout(['email' => 'first@example.com']);
        $this->assertSame('pendiente', $start->order->estado_codigo);

        $this->assertCheckoutFails('ya no está disponible', ['email' => 'second@example.com']);

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, CapacityHold::query()->count());
        $this->assertSame(2, (int) CapacityHold::query()->sum('people'));
    }

    public function test_order_items_are_not_counted_as_confirmed_while_pending(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 2]);

        $this->startCheckout();

        $this->assertSame(0, OrderItem::query()->where('estado_codigo', 'confirmado')->count());
        $this->assertSame(1, OrderItem::query()->where('estado_codigo', 'pendiente')->count());
    }
}

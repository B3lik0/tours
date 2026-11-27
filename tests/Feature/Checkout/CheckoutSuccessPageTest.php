<?php

namespace Tests\Feature\Checkout;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Cart;

class CheckoutSuccessPageTest extends CheckoutTestCase
{
    public function test_an_unknown_token_returns_404(): void
    {
        $this->get('/es/checkout/success/unknown-token')->assertNotFound();
    }

    public function test_the_success_page_shows_a_confirmed_order(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->stripe->markSessionPaid($start->order->stripe_session_id);
        $this->webhook($this->completedEvent($start->order->stripe_session_id))->assertOk();

        $order = $start->order->fresh();

        $this->get('/es/checkout/success/'.$order->public_token)
            ->assertOk()
            ->assertSee('Confirmada')
            ->assertSee($order->booking_code)
            ->assertSee('1,500.00 MXN');
    }

    public function test_the_success_page_confirms_a_pending_order_through_the_api(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $sessionId = (string) $start->order->stripe_session_id;
        $this->stripe->markSessionPaid($sessionId);

        $this->get('/es/checkout/success/'.$start->order->public_token)
            ->assertOk()
            ->assertSee('Confirmada');

        $order = $start->order->fresh();

        $this->assertSame('confirmada', $order->estado_codigo);
        $this->assertSame(1, Payment::query()->count());
        $this->assertContains($sessionId, $this->stripe->retrievedSessions);
    }

    public function test_the_success_page_keeps_an_unpaid_order_pending(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();

        $this->get('/es/checkout/success/'.$start->order->public_token)
            ->assertOk()
            ->assertSee('Pendiente de pago');

        $this->assertSame('pendiente', $start->order->fresh()->estado_codigo);
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(1, Order::query()->count());
    }

    public function test_the_cart_is_emptied_once_the_order_is_confirmed(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 2]);

        $start = $this->startCheckout();
        $this->stripe->markSessionPaid($start->order->stripe_session_id);
        $this->webhook($this->completedEvent($start->order->stripe_session_id))->assertOk();

        // The browser keeps the cart in its own session; replay that session on the request.
        $cartLines = app(Cart::class)->rawLines();
        $this->assertNotEmpty($cartLines);

        $this->withSession(['cart.lines' => $cartLines])
            ->get('/es/checkout/success/'.$start->order->fresh()->public_token)
            ->assertOk()
            ->assertSessionMissing('cart.lines');
    }

    public function test_the_cart_is_kept_while_the_order_is_still_unpaid(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $cartLines = app(Cart::class)->rawLines();
        $this->assertNotEmpty($cartLines);

        $this->withSession(['cart.lines' => $cartLines])
            ->get('/es/checkout/success/'.$start->order->public_token)
            ->assertOk()
            ->assertSee('Pendiente de pago')
            ->assertSessionHas('cart.lines');
    }

    public function test_the_success_page_renders_the_ticket_with_the_chip_for_every_order_state(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();

        $labels = [
            'pendiente' => 'Pendiente de pago',
            'confirmada' => 'Confirmada',
            'expirada' => 'Expirada',
            'pagada_sin_cupo' => 'Pagada sin cupo',
        ];

        foreach ($labels as $state => $label) {
            Order::query()->whereKey($start->order->id)->update(['estado_codigo' => $state]);
            $order = $start->order->fresh();

            $this->get('/es/checkout/success/'.$order->public_token)
                ->assertOk()
                ->assertSee($label)
                ->assertSee($order->booking_code)
                ->assertSee('Isla Mujeres en catamarán')
                ->assertSee('Adulto (12+)')
                ->assertSee('Punto de encuentro')
                ->assertSee('Las tarifas nacionales requieren presentar identificación oficial');
        }
    }
}

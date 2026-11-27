<?php

namespace Tests\Feature\Checkout;

use App\Models\FeeAmortizationConfig;

class CheckoutTicketTest extends CheckoutTestCase
{
    public function test_the_checkout_ticket_renders_the_cart_with_public_prices_only(): void
    {
        FeeAmortizationConfig::query()
            ->where('moneda_codigo', 'MXN')
            ->update(['percentage_bp' => 1000]);

        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 2]);

        $this->get('/es/checkout')
            ->assertOk()
            ->assertSee('Pendiente de pago')
            ->assertSee('Código de reserva')
            ->assertSee('Isla Mujeres en catamarán')
            ->assertSee('Adulto (12+)')
            ->assertSee('× 2')
            ->assertSee('3,333.34 MXN')
            ->assertSee('Punto de encuentro')
            ->assertSee('Marina V Marina')
            ->assertSee('America/Cancun')
            ->assertSee('Total')
            ->assertDontSee('1,500.00 MXN')
            ->assertDontSee('3,000.00 MXN');
    }
}

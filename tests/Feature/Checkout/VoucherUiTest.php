<?php

namespace Tests\Feature\Checkout;

use Tests\Feature\Checkout\Concerns\BuildsVoucherOrders;

class VoucherUiTest extends CheckoutTestCase
{
    use BuildsVoucherOrders;

    public function test_the_confirmation_page_offers_the_voucher_above_the_calendar_card(): void
    {
        $order = $this->voucherOrder('es');

        $html = $this->get('/es/checkout/success/'.$order->public_token)->assertOk()->getContent();

        $this->assertStringContainsString('Descargar voucher (PDF)', $html);
        $this->assertStringContainsString(
            route('booking.voucher', ['locale' => 'es', 'token' => $order->public_token]),
            $html,
        );
        $this->assertStringContainsString(
            'aria-label="Descargar en PDF el voucher de la reserva '.$order->booking_code.'"',
            $html,
        );
        $this->assertStringContainsString('focus-visible:outline-teal-700', $html);
        $this->assertStringContainsString('print:hidden', $html);

        $voucher = strpos($html, 'Descargar voucher (PDF)');
        $calendar = strpos($html, 'Añadir al calendario');

        $this->assertNotFalse($voucher);
        $this->assertNotFalse($calendar);
        $this->assertLessThan($calendar, $voucher);
    }

    public function test_the_english_confirmation_page_translates_the_voucher_action(): void
    {
        $order = $this->voucherOrder('en');

        $this->get('/en/checkout/success/'.$order->public_token)
            ->assertOk()
            ->assertSee('Download voucher (PDF)')
            ->assertSee(route('booking.voucher', ['locale' => 'en', 'token' => $order->public_token]), false)
            ->assertDontSee('Descargar voucher (PDF)');
    }

    public function test_the_voucher_action_is_absent_for_pending_and_cancelled_orders(): void
    {
        $pending = $this->voucherOrder('es', 'pendiente', 'pendiente');
        $cancelled = $this->voucherOrder('es', 'cancelada', 'confirmado');

        $this->get('/es/checkout/success/'.$pending->public_token)
            ->assertOk()
            ->assertDontSee('Descargar voucher (PDF)');

        $this->get('/es/checkout/success/'.$cancelled->public_token)
            ->assertOk()
            ->assertDontSee('Descargar voucher (PDF)');
    }

    public function test_the_voucher_action_is_absent_on_the_checkout_page_before_payment(): void
    {
        $departure = $this->departure();
        $this->addCart($departure, [$this->adult($departure->tour)->id => 1]);

        $this->get('/es/checkout')
            ->assertOk()
            ->assertSee('Pendiente de pago')
            ->assertDontSee('Descargar voucher (PDF)');
    }
}

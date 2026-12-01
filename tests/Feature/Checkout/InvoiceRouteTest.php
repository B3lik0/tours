<?php

namespace Tests\Feature\Checkout;

use App\Livewire\Invoice\RequestForm;
use App\Models\OrderItem;
use Livewire\Livewire;
use Tests\Feature\Checkout\Concerns\BuildsVoucherOrders;

class InvoiceRouteTest extends CheckoutTestCase
{
    use BuildsVoucherOrders;

    public function test_the_invoice_page_is_served_for_a_confirmed_booking(): void
    {
        $order = $this->voucherOrder('es');

        $this->get('/es/booking/'.$order->public_token.'/invoice')
            ->assertOk()
            ->assertSee('Solicitar factura')
            ->assertSee('Razón social')
            ->assertSee('RFC')
            ->assertSee('Régimen fiscal')
            ->assertSee('Código postal fiscal')
            ->assertSee('Uso de CFDI')
            ->assertSee('Correo para recibir la factura')
            ->assertSee('Enviar solicitud de factura');
    }

    public function test_the_invoice_form_prefills_the_order_contact_email(): void
    {
        $order = $this->voucherOrder('es');

        Livewire::test(RequestForm::class, ['order' => $order])
            ->assertSet('invoiceEmail', $order->contact_email);
    }

    public function test_the_invoice_page_renders_in_english(): void
    {
        $order = $this->voucherOrder('en');

        $this->get('/en/booking/'.$order->public_token.'/invoice')
            ->assertOk()
            ->assertSee('Request an invoice')
            ->assertSee('Legal name')
            ->assertSee('RFC (tax ID)')
            ->assertSee('Fiscal postal code')
            ->assertSee('Send invoice request');
    }

    public function test_an_unknown_token_returns_404(): void
    {
        $this->get('/es/booking/unknown-token/invoice')->assertNotFound();
    }

    public function test_the_numeric_order_id_never_resolves_the_invoice_page(): void
    {
        $order = $this->voucherOrder('es');

        $this->get('/es/booking/'.$order->id.'/invoice')->assertNotFound();
    }

    public function test_non_confirmed_orders_return_404(): void
    {
        $pending = $this->voucherOrder('es', 'pendiente', 'pendiente');
        $expired = $this->voucherOrder('es', 'expirada', 'pendiente');
        $cancelled = $this->voucherOrder('es', 'cancelada', 'confirmado');
        $refunded = $this->voucherOrder('es', 'reembolsada', 'confirmado');

        $this->get('/es/booking/'.$pending->public_token.'/invoice')->assertNotFound();
        $this->get('/es/booking/'.$expired->public_token.'/invoice')->assertNotFound();
        $this->get('/es/booking/'.$cancelled->public_token.'/invoice')->assertNotFound();
        $this->get('/es/booking/'.$refunded->public_token.'/invoice')->assertNotFound();
    }

    public function test_a_confirmed_order_with_no_confirmed_items_returns_404(): void
    {
        $order = $this->voucherOrder('es');

        OrderItem::query()->where('order_id', $order->id)->update(['estado_codigo' => 'cancelado']);

        $this->get('/es/booking/'.$order->public_token.'/invoice')->assertNotFound();
    }

    public function test_an_already_requested_invoice_shows_the_date_and_no_form(): void
    {
        $order = $this->voucherOrder('es');
        $order->forceFill(['invoice_requested_at' => now()->subDay()])->save();

        $date = $order->fresh()->invoice_requested_at->locale('es')->isoFormat('LL');

        $this->get('/es/booking/'.$order->public_token.'/invoice')
            ->assertOk()
            ->assertSee('Factura solicitada')
            ->assertSee(__('checkout.invoice.requested_body', ['date' => $date]))
            ->assertDontSee('Enviar solicitud de factura');
    }

    public function test_the_deadline_sentence_follows_the_configuration(): void
    {
        $order = $this->voucherOrder('es');

        config(['invoice.request_deadline_days' => 30]);

        $this->get('/es/booking/'.$order->public_token.'/invoice')
            ->assertOk()
            ->assertSee(__('checkout.invoice.deadline_days', ['days' => 30]));

        config(['invoice.request_deadline_days' => null]);

        $this->get('/es/booking/'.$order->public_token.'/invoice')
            ->assertOk()
            ->assertSee(__('checkout.invoice.deadline_unknown'));
    }

    public function test_the_invoice_page_is_throttled_per_ip(): void
    {
        for ($request = 1; $request <= 20; $request++) {
            $this->get('/es/booking/unknown-token/invoice')->assertNotFound();
        }

        $this->get('/es/booking/unknown-token/invoice')->assertStatus(429);
    }

    public function test_the_page_uses_the_main_site_layout(): void
    {
        $order = $this->voucherOrder('es');

        $this->get('/es/booking/'.$order->public_token.'/invoice')
            ->assertOk()
            ->assertSee('id="main-content"', false)
            ->assertSee(__('site.skip_to_content'));
    }
}

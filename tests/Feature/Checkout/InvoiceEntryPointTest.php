<?php

namespace Tests\Feature\Checkout;

use App\Models\User;
use Tests\Feature\Checkout\Concerns\BuildsVoucherOrders;

class InvoiceEntryPointTest extends CheckoutTestCase
{
    use BuildsVoucherOrders;

    public function test_the_success_page_offers_the_invoice_action_below_the_calendar_card(): void
    {
        $order = $this->voucherOrder('es');

        $html = $this->get('/es/checkout/success/'.$order->public_token)
            ->assertOk()
            ->assertSee('Solicitar factura')
            ->assertSee(route('booking.invoice', ['locale' => 'es', 'token' => $order->public_token]))
            ->getContent();

        $this->assertActionIsBelowTheCalendar($html, 'Solicitar factura', 'Añadir al calendario');
    }

    public function test_the_success_page_offers_the_invoice_action_in_english(): void
    {
        $order = $this->voucherOrder('en');

        $this->get('/en/checkout/success/'.$order->public_token)
            ->assertOk()
            ->assertSee('Request an invoice')
            ->assertSee('Add to calendar')
            ->assertSee(route('booking.invoice', ['locale' => 'en', 'token' => $order->public_token]));
    }

    public function test_the_account_booking_detail_offers_the_invoice_action_below_the_calendar_card(): void
    {
        $user = User::factory()->create();
        $order = $this->voucherOrder('es');
        $order->forceFill(['user_id' => $user->id])->save();

        $html = $this->actingAs($user)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $order->booking_code]))
            ->assertOk()
            ->assertSee('Solicitar factura')
            ->assertSee(route('booking.invoice', ['locale' => 'es', 'token' => $order->public_token]))
            ->getContent();

        $this->assertActionIsBelowTheCalendar($html, 'Solicitar factura', 'Añadir al calendario');
    }

    public function test_the_invoice_action_is_hidden_for_non_confirmed_orders(): void
    {
        $pending = $this->voucherOrder('es', 'pendiente', 'pendiente');
        $cancelled = $this->voucherOrder('es', 'cancelada', 'confirmado');

        foreach ([$pending, $cancelled] as $order) {
            $this->get('/es/checkout/success/'.$order->public_token)
                ->assertOk()
                ->assertDontSee('Solicitar factura');
        }

        $user = User::factory()->create();
        $pending->forceFill(['user_id' => $user->id])->save();

        $this->actingAs($user)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $pending->booking_code]))
            ->assertOk()
            ->assertDontSee('Solicitar factura');

        $englishPending = $this->voucherOrder('en', 'pendiente', 'pendiente');

        $this->get('/en/checkout/success/'.$englishPending->public_token)
            ->assertOk()
            ->assertDontSee('Request an invoice');
    }

    public function test_the_invoice_action_is_hidden_when_every_item_is_cancelled(): void
    {
        $order = $this->voucherOrder('es', 'confirmada', 'cancelado');

        $this->get('/es/checkout/success/'.$order->public_token)
            ->assertOk()
            ->assertDontSee('Solicitar factura');
    }

    public function test_a_requested_invoice_shows_the_date_instead_of_the_action(): void
    {
        $order = $this->voucherOrder('es');
        $order->forceFill(['invoice_requested_at' => now()->subDay()])->save();

        $date = $order->fresh()->invoice_requested_at->locale('es')->isoFormat('LL');

        $this->get('/es/checkout/success/'.$order->public_token)
            ->assertOk()
            ->assertSee(__('checkout.invoice.requested_on', ['date' => $date]))
            ->assertDontSee(__('checkout.invoice.action'));
    }

    public function test_a_requested_invoice_shows_the_english_date_line(): void
    {
        $order = $this->voucherOrder('en');
        $order->forceFill(['invoice_requested_at' => now()->subDay()])->save();

        $date = $order->fresh()->invoice_requested_at->locale('en')->isoFormat('LL');

        $this->get('/en/checkout/success/'.$order->public_token)
            ->assertOk()
            ->assertSee(__('checkout.invoice.requested_on', ['date' => $date], 'en'))
            ->assertDontSee(__('checkout.invoice.action', [], 'en'));
    }

    private function assertActionIsBelowTheCalendar(string $html, string $action, string $calendar): void
    {
        $actionPosition = strpos($html, $action);
        $calendarPosition = strpos($html, $calendar);

        $this->assertNotFalse($actionPosition);
        $this->assertNotFalse($calendarPosition);
        $this->assertGreaterThan($calendarPosition, $actionPosition);
    }
}

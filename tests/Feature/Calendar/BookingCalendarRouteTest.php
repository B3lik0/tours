<?php

namespace Tests\Feature\Calendar;

use App\Models\Order;
use App\Models\OrderItem;

class BookingCalendarRouteTest extends CalendarTestCase
{
    public function test_the_calendar_route_returns_the_ics_with_inline_headers(): void
    {
        $order = $this->confirmedOrder();

        $response = $this->get('/es/booking/'.$order->public_token.'/calendar.ics');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8; method=PUBLISH')
            ->assertHeader('Content-Disposition', 'inline; filename="tours-'.$order->booking_code.'.ics"')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('BEGIN:VCALENDAR')
            ->assertSee('BEGIN:VEVENT')
            ->assertSee('END:VCALENDAR');

        $body = str_replace("\r\n ", '', (string) $response->getContent());

        $this->assertStringContainsString(
            route('checkout.success', ['locale' => 'es', 'token' => $order->public_token]),
            $body
        );
        $this->assertStringNotContainsString('/checkout/success/'.$order->id.'/', $body);
    }

    public function test_an_unknown_token_returns_404(): void
    {
        $this->get('/es/booking/unknown-token/calendar.ics')->assertNotFound();
    }

    public function test_pending_expired_and_cancelled_orders_return_404(): void
    {
        $pending = $this->pendingOrder();
        $expired = $this->confirmedOrder();
        $cancelled = $this->confirmedOrder();
        $fullyCancelled = $this->confirmedOrder();

        Order::query()->whereKey($expired->id)->update(['estado_codigo' => 'expirada']);
        Order::query()->whereKey($cancelled->id)->update(['estado_codigo' => 'cancelada']);
        OrderItem::query()->where('order_id', $fullyCancelled->id)->update(['estado_codigo' => 'cancelado']);

        $this->get('/es/booking/'.$pending->public_token.'/calendar.ics')->assertNotFound();
        $this->get('/es/booking/'.$expired->public_token.'/calendar.ics')->assertNotFound();
        $this->get('/es/booking/'.$cancelled->public_token.'/calendar.ics')->assertNotFound();
        $this->get('/es/booking/'.$fullyCancelled->public_token.'/calendar.ics')->assertNotFound();
    }

    public function test_the_calendar_route_is_throttled_per_ip(): void
    {
        for ($request = 1; $request <= 30; $request++) {
            $this->get('/es/booking/unknown-token/calendar.ics')->assertNotFound();
        }

        $this->get('/es/booking/unknown-token/calendar.ics')->assertStatus(429);
    }
}

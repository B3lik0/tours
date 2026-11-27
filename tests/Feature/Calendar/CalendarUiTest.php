<?php

namespace Tests\Feature\Calendar;

use Carbon\CarbonImmutable;

class CalendarUiTest extends CalendarTestCase
{
    public function test_warnings_live_inside_the_ticket_and_the_calendar_sits_outside_it(): void
    {
        $order = $this->confirmedOrder();

        $html = $this->get('/es/checkout/success/'.$order->public_token)->assertOk()->getContent();

        $articleEnd = strpos($html, '</article>');
        $warnings = strpos($html, 'Advertencias del tour');
        $calendar = strpos($html, 'Añadir al calendario');

        $this->assertNotFalse($articleEnd);
        $this->assertNotFalse($warnings, 'the warnings section is rendered');
        $this->assertNotFalse($calendar, 'the calendar block is rendered');
        $this->assertLessThan($articleEnd, $warnings, 'warnings are inside the ticket');
        $this->assertGreaterThan($articleEnd, $calendar, 'the calendar is outside the ticket');
        $this->assertSame(1, substr_count($html, 'Advertencias del tour'));
    }

    public function test_the_confirmation_page_offers_google_calendar_and_the_ics_file(): void
    {
        $order = $this->confirmedOrder();

        $response = $this->get('/es/checkout/success/'.$order->public_token);

        $response->assertOk()
            ->assertSee('Añadir al calendario')
            ->assertSee('Google Calendar')
            ->assertSee('Apple Calendar / Outlook')
            ->assertSee(route('booking.calendar', ['locale' => 'es', 'token' => $order->public_token]), false)
            ->assertSee('focus-visible:outline-teal-700', false)
            ->assertSee('print:hidden', false)
            ->assertSee('aria-label="Añadir Isla Mujeres en catamarán', false);
    }

    public function test_the_calendar_block_is_absent_for_a_past_booking(): void
    {
        $order = $this->confirmedOrder();
        $order->items->first()->departure->update(['starts_at' => CarbonImmutable::now()->subHour()]);

        $this->get('/es/checkout/success/'.$order->public_token)
            ->assertOk()
            ->assertDontSee('Añadir al calendario');
    }

    public function test_the_calendar_block_is_absent_for_non_confirmed_orders(): void
    {
        $order = $this->pendingOrder();

        $this->get('/es/checkout/success/'.$order->public_token)
            ->assertOk()
            ->assertDontSee('Añadir al calendario');
    }

    public function test_the_calendar_block_is_absent_on_the_checkout_page_before_payment(): void
    {
        $departure = $this->departure();
        $this->addCart($departure, [$this->adult($departure->tour)->id => 1]);

        $this->get('/es/checkout')
            ->assertOk()
            ->assertSee('Pendiente de pago')
            ->assertDontSee('Añadir al calendario');
    }

    public function test_a_multi_item_order_gets_one_google_link_per_reservation(): void
    {
        $first = $this->departure();
        $second = $this->secondDeparture($first->tour);
        $order = $this->confirmedOrderWithDepartures([$first, $second]);

        $html = $this->get('/es/checkout/success/'.$order->public_token)->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'https://calendar.google.com/calendar/render'));
        $this->assertSame(2, substr_count($html, 'Google Calendar · '));
        $this->assertSame(1, substr_count($html, 'Apple Calendar / Outlook'));
    }

    public function test_the_calendar_labels_are_translated_to_english(): void
    {
        $order = $this->confirmedOrder('en');

        $this->get('/en/checkout/success/'.$order->public_token)
            ->assertOk()
            ->assertSee('Add to calendar')
            ->assertSee('Google Calendar')
            ->assertSee('Apple Calendar / Outlook')
            ->assertDontSee('Añadir al calendario');
    }
}

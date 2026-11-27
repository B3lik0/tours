<?php

namespace Tests\Feature\Calendar;

use App\Models\OrderItem;
use App\Services\Calendar\CalendarLinks;
use App\Services\Currency;
use Carbon\CarbonImmutable;

class CalendarLinksTest extends CalendarTestCase
{
    public function test_a_confirmed_booking_becomes_one_event_with_the_booking_facts_and_no_prices(): void
    {
        $departure = $this->departure();
        $departure->update(['starts_at' => CarbonImmutable::parse('2027-01-15 13:00:00', 'UTC')]);

        $order = $this->confirmedOrderWithDepartures([$departure->fresh()]);
        $links = new CalendarLinks;
        $events = $links->events($order);

        $this->assertCount(1, $events);

        $event = $events[0];
        $this->assertSame('2027-01-15 13:00:00', $event->startsAt->format('Y-m-d H:i:s'));
        $this->assertSame('08:00', $event->startsAt->setTimezone('America/Cancun')->format('H:i'));
        $this->assertSame('2027-01-15 21:00:00', $event->endsAt->format('Y-m-d H:i:s'));
        $this->assertSame('America/Cancun', $event->timezone);
        $this->assertSame('Isla Mujeres en catamarán', $event->title);
        $this->assertSame('Marina V Marina, km 5.5 de la Zona Hotelera, Cancún.', $event->location);

        $confirmationUrl = route('checkout.success', [
            'locale' => 'es',
            'token' => $order->public_token,
        ]);

        $this->assertStringContainsString('Código de reserva: '.$order->booking_code, $event->description);
        $this->assertStringContainsString('Adulto (12+) × 1', $event->description);
        $this->assertStringContainsString('Llega 30 minutos antes', $event->description);
        $this->assertStringContainsString('Cancelación gratuita hasta 24 horas antes', $event->description);
        $this->assertStringContainsString($confirmationUrl, $event->description);
        $this->assertStringNotContainsString('1,500.00', $event->description);
        $this->assertStringNotContainsString(Currency::format(150000, 'MXN'), $event->description);
        $this->assertStringNotContainsString('MXN', $event->description);
        $this->assertStringNotContainsString('ana@example.com', $event->description);
        $this->assertStringNotContainsString('Ana Traveler', $event->description);

        $ics = $links->ics($events);

        $this->assertStringContainsString('DTSTART:20270115T130000Z', $ics);
        $this->assertStringContainsString('DTEND:20270115T210000Z', $ics);
        $this->assertStringContainsString('STATUS:CONFIRMED', $ics);
        $this->assertSame(1, substr_count($ics, 'BEGIN:VEVENT'));
    }

    public function test_a_zero_duration_uses_three_hours_and_marks_the_assumption(): void
    {
        $tour = $this->tour();
        $tour->update(['duration_minutes' => 0]);

        $departure = $this->departure($tour);
        $departure->update(['starts_at' => CarbonImmutable::parse('2027-02-10 10:00:00', 'UTC')]);

        $order = $this->confirmedOrderWithDepartures([$departure->fresh()]);
        $links = new CalendarLinks;
        $events = $links->events($order);

        $this->assertCount(1, $events);
        $this->assertTrue($events[0]->durationAssumed);
        $this->assertSame('2027-02-10 13:00:00', $events[0]->endsAt->format('Y-m-d H:i:s'));
        $this->assertStringContainsString('Duración estimada: 3 horas', $events[0]->description);
        $this->assertStringContainsString('Duración estimada: 3 horas', str_replace("\r\n ", '', $links->ics($events)));
    }

    public function test_cancelled_items_are_skipped_and_multiple_confirmed_items_render_multiple_events(): void
    {
        $first = $this->departure();
        $second = $this->secondDeparture($first->tour);

        $order = $this->confirmedOrderWithDepartures([$first, $second]);
        $cancelledItemId = $order->items->first()->id;
        $remainingItemId = $order->items->first(fn (OrderItem $item): bool => $item->id !== $cancelledItemId)->id;

        $this->assertCount(2, $order->items);
        $this->assertCount(2, app(CalendarLinks::class)->events($order));
        $this->assertSame(2, substr_count(app(CalendarLinks::class)->ics(app(CalendarLinks::class)->events($order)), 'BEGIN:VEVENT'));

        OrderItem::query()->whereKey($cancelledItemId)->update(['estado_codigo' => 'cancelado']);

        $events = app(CalendarLinks::class)->events($order->fresh());

        $this->assertCount(1, $events);
        $this->assertSame($remainingItemId, $events[0]->itemId);
        $this->assertSame(1, substr_count(app(CalendarLinks::class)->ics($events), 'BEGIN:VEVENT'));
    }

    public function test_the_event_title_uses_the_order_locale(): void
    {
        $order = $this->confirmedOrder('en');
        $links = new CalendarLinks;
        $events = $links->events($order->fresh());

        $this->assertCount(1, $events);
        $this->assertSame('Isla Mujeres Catamaran', $events[0]->title);
        $this->assertStringContainsString('Booking code: '.$order->booking_code, $events[0]->description);
        $this->assertStringContainsString('Arrival instructions', $events[0]->description);
    }

    public function test_the_uid_is_stable_and_combines_the_booking_code_the_item_and_the_host(): void
    {
        $order = $this->confirmedOrder();
        $links = new CalendarLinks;
        $item = $order->items->first();
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        $first = $links->events($order)[0]->uid;
        $second = $links->events($order->fresh())[0]->uid;

        $this->assertSame($first, $second);
        $this->assertSame($order->booking_code.'-'.$item->id.'@'.$host, $first);
    }
}

<?php

namespace Tests\Unit\Calendar;

use App\Services\Calendar\CalendarEvent;
use App\Services\Calendar\CalendarLinks;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class GoogleCalendarUrlTest extends TestCase
{
    public function test_the_google_url_uses_the_template_action_with_utc_dates_and_the_tour_timezone(): void
    {
        $url = (new CalendarLinks)->googleUrl($this->event());

        $parts = parse_url($url);

        $this->assertSame('https', $parts['scheme']);
        $this->assertSame('calendar.google.com', $parts['host']);
        $this->assertSame('/calendar/render', $parts['path']);

        parse_str($parts['query'], $query);

        $this->assertSame('TEMPLATE', $query['action']);
        $this->assertSame('20270115T130000Z/20270115T210000Z', $query['dates']);
        $this->assertSame('America/Cancun', $query['ctz']);
        $this->assertSame('Isla Mujeres en catamarán', $query['text']);
        $this->assertSame('Marina V Marina, km 5.5 de la Zona Hotelera, Cancún.', $query['location']);
    }

    public function test_the_google_url_percent_encodes_every_value_and_keeps_the_details_plain_text(): void
    {
        $details = "Código de reserva: ABC123\nParticipantes: Adulto (12+) × 1\nPregunta: ¿lista & lista?";
        $url = (new CalendarLinks)->googleUrl($this->event([
            'title' => 'Isla Mujeres & catamarán, ¿lista?',
            'description' => $details,
        ]));

        $this->assertStringNotContainsString(' ', $url);
        $this->assertStringContainsString('%26', $url);
        $this->assertStringContainsString('%C3%A1', $url);
        $this->assertStringContainsString('%0A', $url);

        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('Isla Mujeres & catamarán, ¿lista?', $query['text']);
        $this->assertSame($details, $query['details']);
    }

    private function event(array $overrides = []): CalendarEvent
    {
        return new CalendarEvent(...array_merge([
            'itemId' => 7,
            'uid' => 'ABC123-7@localhost',
            'title' => 'Isla Mujeres en catamarán',
            'startsAt' => CarbonImmutable::parse('2027-01-15 13:00:00', 'UTC'),
            'endsAt' => CarbonImmutable::parse('2027-01-15 21:00:00', 'UTC'),
            'timezone' => 'America/Cancun',
            'location' => 'Marina V Marina, km 5.5 de la Zona Hotelera, Cancún.',
            'description' => 'Código de reserva: ABC123',
            'url' => 'https://tours.test/es/checkout/success/token-123',
            'alarmDescription' => 'Recordatorio: Isla Mujeres en catamarán empieza en 24 horas',
        ], $overrides));
    }
}

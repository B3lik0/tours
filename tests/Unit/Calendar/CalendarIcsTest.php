<?php

namespace Tests\Unit\Calendar;

use App\Services\Calendar\CalendarEvent;
use App\Services\Calendar\CalendarLinks;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class CalendarIcsTest extends TestCase
{
    public function test_the_ics_has_the_rfc_headers_and_crlf_line_endings(): void
    {
        $ics = (new CalendarLinks)->ics([$this->event()], CarbonImmutable::parse('2026-11-27 18:30:00', 'UTC'));

        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\nVERSION:2.0\r\n", $ics);
        $this->assertStringContainsString('PRODID:-//'.config('app.name')."//Booking Calendar//EN\r\n", $ics);
        $this->assertStringContainsString("CALSCALE:GREGORIAN\r\n", $ics);
        $this->assertStringContainsString("METHOD:PUBLISH\r\n", $ics);
        $this->assertStringEndsWith("END:VCALENDAR\r\n", $ics);
        $this->assertSame(0, preg_match('/(?<!\r)\n/', $ics));
        $this->assertSame(0, preg_match('/\r(?!\n)/', $ics));
    }

    public function test_the_ics_renders_the_event_with_a_utc_start_end_and_stamp(): void
    {
        $ics = (new CalendarLinks)->ics([$this->event()], CarbonImmutable::parse('2026-11-27 18:30:00', 'UTC'));

        $this->assertStringContainsString("DTSTAMP:20261127T183000Z\r\n", $ics);
        $this->assertStringContainsString("DTSTART:20270115T130000Z\r\n", $ics);
        $this->assertStringContainsString("DTEND:20270115T210000Z\r\n", $ics);
        $this->assertStringContainsString("SUMMARY:Isla Mujeres en catamarán\r\n", $ics);
        $this->assertStringContainsString("LOCATION:Marina V Marina\, km 5.5 de la Zona Hotelera\, Cancún.\r\n", $ics);
        $this->assertStringContainsString("URL:https://tours.test/es/checkout/success/token-123\r\n", $ics);
        $this->assertStringContainsString("STATUS:CONFIRMED\r\n", $ics);
    }

    public function test_the_ics_contains_a_24_hour_display_alarm(): void
    {
        $ics = (new CalendarLinks)->ics([$this->event()]);

        $this->assertStringContainsString("BEGIN:VALARM\r\n", $ics);
        $this->assertStringContainsString("ACTION:DISPLAY\r\n", $ics);
        $this->assertStringContainsString("DESCRIPTION:Recordatorio: Isla Mujeres en catamarán empieza en 24 horas\r\n", $ics);
        $this->assertStringContainsString("TRIGGER:-PT24H\r\n", $ics);
        $this->assertStringContainsString("END:VALARM\r\n", $ics);
    }

    public function test_the_ics_folds_long_lines_at_75_octets_without_splitting_multibyte_characters(): void
    {
        $title = str_repeat('ñandú del Caribe, ', 12);
        $event = $this->event(['title' => $title]);
        $ics = (new CalendarLinks)->ics([$event]);

        foreach (explode("\r\n", rtrim($ics, "\r\n")) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
            $this->assertTrue(mb_check_encoding($line, 'UTF-8'));
        }

        $unfolded = str_replace("\r\n ", '', $ics);

        $this->assertStringContainsString('SUMMARY:'.$this->escape($title), $unfolded);
        $this->assertGreaterThan(1, substr_count($ics, "\r\n "));
    }

    public function test_the_ics_escapes_backslashes_semicolons_commas_and_newlines(): void
    {
        $event = $this->event([
            'title' => 'Ruta; playa, con \\ barra',
            'location' => "Muelle; norte,\nsegunda puerta",
            'description' => "Primera línea\nSegunda línea; con coma, y barra \\ final",
        ]);

        $ics = (new CalendarLinks)->ics([$event]);

        $this->assertStringContainsString('SUMMARY:Ruta\; playa\, con \\\\ barra'."\r\n", $ics);
        $this->assertStringContainsString('LOCATION:Muelle\; norte\,\\nsegunda puerta'."\r\n", $ics);
        $this->assertStringContainsString('Primera línea\nSegunda línea\; con coma\, y barra \\\\ final', $ics);
        $this->assertStringContainsString('DESCRIPTION:Primera línea\\nSegunda línea', $ics);
    }

    public function test_the_uid_is_stable_and_uses_the_booking_code_item_and_host(): void
    {
        $links = new CalendarLinks;
        $event = $this->event();

        $first = $links->ics([$event]);
        $second = $links->ics([$event]);

        $this->assertStringContainsString("UID:ABC123-7@localhost\r\n", $first);
        $this->assertSame($first, $second);
    }

    public function test_several_events_render_several_vevents(): void
    {
        $second = $this->event([
            'itemId' => 8,
            'uid' => 'ABC123-8@localhost',
            'title' => 'Cenote Dos Ojos',
            'startsAt' => CarbonImmutable::parse('2027-01-16 14:00:00', 'UTC'),
            'endsAt' => CarbonImmutable::parse('2027-01-16 20:00:00', 'UTC'),
        ]);

        $ics = (new CalendarLinks)->ics([$this->event(), $second]);

        $this->assertSame(2, substr_count($ics, 'BEGIN:VEVENT'));
        $this->assertSame(2, substr_count($ics, 'END:VEVENT'));
        $this->assertStringContainsString('UID:ABC123-8@localhost', $ics);
        $this->assertStringContainsString('SUMMARY:Cenote Dos Ojos', $ics);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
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
            'description' => "Código de reserva: ABC123\nParticipantes: Adulto (12+) × 1\nConsulta tu reserva: https://tours.test/es/checkout/success/token-123",
            'url' => 'https://tours.test/es/checkout/success/token-123',
            'alarmDescription' => 'Recordatorio: Isla Mujeres en catamarán empieza en 24 horas',
        ], $overrides));
    }

    private function escape(string $value): string
    {
        return (new CalendarLinks)->escape($value);
    }
}

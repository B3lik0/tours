<?php

namespace App\Services\Calendar;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Tour;
use App\Services\TourContent;
use Carbon\CarbonImmutable;

/**
 * Builds the calendar payload shared by the confirmation page, the account
 * booking detail, the confirmation email and the public .ics route. It is
 * plain PHP: no package, no external service.
 */
final class CalendarLinks
{
    public const FALLBACK_DURATION_MINUTES = 180;

    /**
     * One event per confirmed order item, in the order locale.
     *
     * @return list<CalendarEvent>
     */
    public function events(Order $order): array
    {
        $order->loadMissing([
            'items.lines',
            'items.departure.tour.translations',
        ]);

        $locale = self::locale($order->locale);
        $confirmationUrl = route('checkout.success', [
            'locale' => $locale,
            'token' => $order->public_token,
        ]);

        $events = [];

        foreach ($order->items as $item) {
            if ($item->estado_codigo !== 'confirmado') {
                continue;
            }

            $departure = $item->departure;
            $tour = $departure->tour;
            $title = TourContent::field($tour, 'name', $locale) ?? $tour->slug;
            $startsAt = CarbonImmutable::instance($departure->starts_at)->utc();

            $duration = (int) $tour->duration_minutes;
            $durationAssumed = $duration <= 0;
            $endsAt = $startsAt->addMinutes($durationAssumed ? self::FALLBACK_DURATION_MINUTES : $duration);

            $description = $this->description($order, $item, $tour, $locale, $confirmationUrl, $durationAssumed);

            $events[] = new CalendarEvent(
                itemId: (int) $item->id,
                uid: sprintf('%s-%d@%s', $order->booking_code, $item->id, self::host()),
                title: $title,
                startsAt: $startsAt,
                endsAt: $endsAt,
                timezone: (string) $tour->timezone,
                location: TourContent::field($tour, 'meeting_point', $locale),
                description: $description,
                url: $confirmationUrl,
                alarmDescription: (string) trans('checkout.calendar.alarm', ['tour' => $title], $locale),
                durationAssumed: $durationAssumed,
            );
        }

        return $events;
    }

    /**
     * Google Calendar template link. Defaults to the tour timezone so the
     * traveler sees local hours even when the dates are sent in UTC.
     */
    public function googleUrl(CalendarEvent $event): string
    {
        $query = http_build_query([
            'action' => 'TEMPLATE',
            'text' => $event->title,
            'dates' => $this->utcDate($event->startsAt).'/'.$this->utcDate($event->endsAt),
            'details' => $event->description,
            'location' => $event->location ?? '',
            'ctz' => $event->timezone,
        ], '', '&', PHP_QUERY_RFC3986);

        return 'https://calendar.google.com/calendar/render?'.$query;
    }

    /**
     * RFC 5545 calendar with one VEVENT per event and a 24 hour reminder.
     *
     * @param  list<CalendarEvent>  $events
     */
    public function ics(array $events, ?CarbonImmutable $now = null): string
    {
        $now ??= CarbonImmutable::now('UTC');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.config('app.name').'//Booking Calendar//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
        ];

        foreach ($events as $event) {
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:'.$event->uid;
            $lines[] = 'DTSTAMP:'.$this->utcDate($now);
            $lines[] = 'DTSTART:'.$this->utcDate($event->startsAt);
            $lines[] = 'DTEND:'.$this->utcDate($event->endsAt);
            $lines[] = 'SUMMARY:'.$this->escape($event->title);

            if ($event->location !== null) {
                $lines[] = 'LOCATION:'.$this->escape($event->location);
            }

            $lines[] = 'DESCRIPTION:'.$this->escape($event->description);
            $lines[] = 'URL:'.$event->url;
            $lines[] = 'STATUS:CONFIRMED';
            $lines[] = 'BEGIN:VALARM';
            $lines[] = 'ACTION:DISPLAY';
            $lines[] = 'DESCRIPTION:'.$this->escape($event->alarmDescription);
            $lines[] = 'TRIGGER:-PT24H';
            $lines[] = 'END:VALARM';
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode('', array_map(fn (string $line): string => $this->fold($line)."\r\n", $lines));
    }

    /**
     * Escapes an RFC 5545 TEXT value: backslash first, then newlines,
     * semicolons and commas.
     */
    public function escape(string $value): string
    {
        $value = str_replace('\\', '\\\\', $value);
        $value = str_replace(["\r\n", "\r", "\n"], '\\n', $value);

        return str_replace([';', ','], ['\\;', '\\,'], $value);
    }

    /**
     * Folds a property line at 75 octets, never splitting a multibyte
     * character. Continuation lines start with one space.
     */
    public function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $folded = '';
        $octets = 0;

        foreach (mb_str_split($line, 1, 'UTF-8') as $character) {
            $length = strlen($character);

            if ($octets + $length > 75) {
                $folded .= "\r\n ";
                $octets = 1;
            }

            $folded .= $character;
            $octets += $length;
        }

        return $folded;
    }

    private function description(
        Order $order,
        OrderItem $item,
        Tour $tour,
        string $locale,
        string $confirmationUrl,
        bool $durationAssumed,
    ): string {
        $participants = $item->lines
            ->map(fn ($line): string => $line->name.' × '.$line->quantity)
            ->implode(', ');

        $lines = [
            trans('checkout.ticket.booking_code', [], $locale).': '.$order->booking_code,
        ];

        if ($participants !== '') {
            $lines[] = trans('checkout.ticket.participants', [], $locale).': '.$participants;
        }

        $arrival = TourContent::field($tour, 'arrival_instructions', $locale);

        if ($arrival !== null) {
            $lines[] = trans('checkout.calendar.arrival', [], $locale).': '.$arrival;
        }

        $lines[] = trans('checkout.calendar.cancellation', [
            'hours' => (int) $tour->cancellation_hours,
        ], $locale);

        if ($durationAssumed) {
            $lines[] = trans('checkout.calendar.duration_assumed', [], $locale);
        }

        $lines[] = trans('checkout.calendar.confirmation', [], $locale).': '.$confirmationUrl;

        return implode("\n", $lines);
    }

    private function utcDate(CarbonImmutable $date): string
    {
        return $date->utc()->format('Ymd\THis\Z');
    }

    private static function host(): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : 'localhost';
    }

    private static function locale(?string $locale): string
    {
        return in_array($locale, ['es', 'en'], true) ? $locale : 'es';
    }
}

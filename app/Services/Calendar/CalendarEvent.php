<?php

namespace App\Services\Calendar;

use Carbon\CarbonImmutable;

/**
 * One confirmed booking ready to be rendered as an .ics event or a Google
 * Calendar link. All dates are stored in UTC; the display timezone is the
 * tour timezone.
 */
final readonly class CalendarEvent
{
    public function __construct(
        public int $itemId,
        public string $uid,
        public string $title,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public string $timezone,
        public ?string $location,
        public string $description,
        public string $url,
        public string $alarmDescription,
        public bool $durationAssumed = false,
    ) {}
}

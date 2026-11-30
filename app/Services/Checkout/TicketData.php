<?php

namespace App\Services\Checkout;

use App\Models\Order;
use App\Services\Calendar\CalendarEvent;
use App\Services\Calendar\CalendarLinks;
use App\Services\Currency;
use App\Services\TourContent;
use Carbon\CarbonInterface;

/**
 * View-ready ticket shared by the checkout summary, the success page and the
 * confirmation email, so labels, dates and prices never diverge.
 */
final class TicketData
{
    /**
     * @param  list<array{
     *     tour_name: string,
     *     date: string,
     *     time: string,
     *     timezone: string,
     *     starts_at: string,
     *     meeting_point: string|null,
     *     arrival_instructions: string|null,
     *     participants: list<array{name: string, quantity: int, subtotal: int}>,
     *     cancellation_hours: int
     * }>  $groups
     * @param  list<array{
     *     tour_name: string,
     *     warnings: list<array{text: string, amount: int|null, currency: string|null}>
     * }>  $warningGroups
     * @param  array{
     *     ics_url: string,
     *     google: list<array{url: string, label: string, aria: string}>
     * }|null  $calendar
     */
    private function __construct(
        public readonly string $brand,
        public readonly string $statusKey,
        public readonly string $statusLabel,
        public readonly string $statusTone,
        public readonly ?string $bookingCode,
        public readonly string $publicToken,
        public readonly bool $voucherEligible,
        public readonly string $contactName,
        public readonly string $contactEmail,
        public readonly string $currency,
        public readonly int $total,
        public readonly array $groups,
        public readonly array $warningGroups,
        public readonly ?array $calendar,
        public readonly string $locale,
    ) {}

    public static function fromOrder(Order $order, ?string $locale = null, bool $confirmedOnly = false): self
    {
        $order->loadMissing([
            'items.lines.category.translations',
            'items.departure.tour.translations',
            'items.departure.tour.warnings.translations',
        ]);

        $locale = self::normalizeLocale($locale ?? $order->locale);
        $groups = [];
        $warningGroups = [];
        $seenTours = [];
        $hasConfirmedItem = $order->items->contains(
            fn ($item): bool => $item->estado_codigo === 'confirmado',
        );

        foreach ($order->items as $item) {
            if ($confirmedOnly && $item->estado_codigo !== 'confirmado') {
                continue;
            }
            $departure = $item->departure;
            $tour = $departure->tour;
            $tourName = TourContent::field($tour, 'name', $locale) ?? $tour->slug;

            $participants = $item->lines
                ->map(fn ($line) => [
                    'name' => TourContent::categoryName($line->category, $locale) ?: $line->name,
                    'quantity' => (int) $line->quantity,
                    'subtotal' => (int) $line->public_price * (int) $line->quantity,
                ])
                ->values()
                ->all();

            $groups[] = self::group(
                $tourName,
                $departure->starts_at,
                $tour->timezone,
                TourContent::field($tour, 'meeting_point', $locale),
                TourContent::field($tour, 'arrival_instructions', $locale),
                $participants,
                (int) $tour->cancellation_hours,
                $locale,
            );

            if (isset($seenTours[$tour->id])) {
                continue;
            }

            $seenTours[$tour->id] = true;
            $warnings = $tour->warnings
                ->sortBy('position')
                ->map(fn ($warning) => [
                    'text' => TourContent::warningText($warning, $locale),
                    'amount' => $warning->amount === null ? null : (int) $warning->amount,
                    'currency' => $warning->moneda_codigo,
                ])
                ->filter(fn (array $warning) => $warning['text'] !== null && $warning['text'] !== '')
                ->values()
                ->all();

            if ($warnings !== []) {
                $warningGroups[] = [
                    'tour_name' => $tourName,
                    'warnings' => $warnings,
                ];
            }
        }

        return new self(
            brand: (string) config('app.name'),
            statusKey: (string) $order->estado_codigo,
            statusLabel: trans('checkout.ticket.statuses.'.$order->estado_codigo, [], $locale),
            statusTone: self::statusTone((string) $order->estado_codigo),
            bookingCode: (string) $order->booking_code,
            publicToken: (string) $order->public_token,
            voucherEligible: $order->estado_codigo === 'confirmada' && $hasConfirmedItem,
            contactName: (string) $order->contact_name,
            contactEmail: (string) $order->contact_email,
            currency: (string) $order->moneda_codigo,
            total: (int) $order->total,
            groups: $groups,
            warningGroups: $warningGroups,
            calendar: self::calendar($order, $locale),
            locale: $locale,
        );
    }

    /**
     * @param  array<string, mixed>  $cart  Cart::summary() output
     */
    public static function fromCart(array $cart, ?string $contactName = null, ?string $contactEmail = null, ?string $locale = null): self
    {
        $locale = self::normalizeLocale($locale ?? app()->getLocale());
        $groups = [];

        foreach ($cart['lines'] ?? [] as $line) {
            $tour = $line['tour'];

            $groups[] = self::group(
                (string) $line['tour_name'],
                $line['departure']->starts_at,
                $tour->timezone,
                TourContent::field($tour, 'meeting_point', $locale),
                TourContent::field($tour, 'arrival_instructions', $locale),
                array_map(fn (array $participant) => [
                    'name' => (string) $participant['name'],
                    'quantity' => (int) $participant['quantity'],
                    'subtotal' => (int) $participant['subtotal'],
                ], $line['participants']),
                (int) $tour->cancellation_hours,
                $locale,
            );
        }

        return new self(
            brand: (string) config('app.name'),
            statusKey: 'pendiente',
            statusLabel: trans('checkout.ticket.statuses.pendiente', [], $locale),
            statusTone: 'amber',
            bookingCode: null,
            publicToken: '',
            voucherEligible: false,
            contactName: trim((string) $contactName),
            contactEmail: trim((string) $contactEmail),
            currency: (string) ($cart['currency'] ?? Currency::DEFAULT),
            total: (int) ($cart['total'] ?? 0),
            groups: $groups,
            warningGroups: [],
            calendar: null,
            locale: $locale,
        );
    }

    /**
     * The "add to calendar" block belongs to confirmed, still upcoming
     * bookings only; the cart preview and past tours never get it.
     *
     * @return array{
     *     ics_url: string,
     *     google: list<array{url: string, label: string, aria: string}>
     * }|null
     */
    private static function calendar(Order $order, string $locale): ?array
    {
        if ($order->estado_codigo !== 'confirmada') {
            return null;
        }

        $links = new CalendarLinks;
        $events = array_values(array_filter(
            $links->events($order),
            fn (CalendarEvent $event): bool => $event->startsAt->isFuture(),
        ));

        if ($events === []) {
            return null;
        }

        $multiple = count($events) > 1;
        $google = [];

        foreach ($events as $event) {
            $date = $event->startsAt->copy()->setTimezone($event->timezone)->locale($locale)->isoFormat('LL');

            $google[] = [
                'url' => $links->googleUrl($event),
                'label' => (string) trans(
                    $multiple ? 'checkout.calendar.google_with_date' : 'checkout.calendar.google',
                    ['date' => $date],
                    $locale,
                ),
                'aria' => (string) trans('checkout.calendar.google_aria', [
                    'tour' => $event->title,
                    'date' => $date,
                ], $locale),
            ];
        }

        return [
            'ics_url' => route('booking.calendar', [
                'locale' => $locale,
                'token' => $order->public_token,
            ]),
            'google' => $google,
        ];
    }

    /**
     * @param  list<array{name: string, quantity: int, subtotal: int}>  $participants
     * @return array{
     *     tour_name: string,
     *     date: string,
     *     time: string,
     *     timezone: string,
     *     starts_at: string,
     *     meeting_point: string|null,
     *     arrival_instructions: string|null,
     *     participants: list<array{name: string, quantity: int, subtotal: int}>,
     *     cancellation_hours: int
     * }
     */
    private static function group(
        string $tourName,
        CarbonInterface $startsAt,
        string $timezone,
        ?string $meetingPoint,
        ?string $arrivalInstructions,
        array $participants,
        int $cancellationHours,
        string $locale,
    ): array {
        $local = $startsAt->copy()->setTimezone($timezone)->locale($locale);

        return [
            'tour_name' => $tourName,
            'date' => $local->isoFormat('LL'),
            'time' => $local->format('H:i'),
            'timezone' => $timezone,
            'starts_at' => $local->toIso8601String(),
            'meeting_point' => $meetingPoint,
            'arrival_instructions' => $arrivalInstructions,
            'participants' => $participants,
            'cancellation_hours' => $cancellationHours,
        ];
    }

    private static function statusTone(string $state): string
    {
        return match ($state) {
            'confirmada' => 'green',
            'expirada', 'reembolsada' => 'slate',
            'pagada_sin_cupo', 'cancelada' => 'red',
            default => 'amber',
        };
    }

    private static function normalizeLocale(?string $locale): string
    {
        return in_array($locale, ['es', 'en'], true) ? $locale : 'es';
    }
}

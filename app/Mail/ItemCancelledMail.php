<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use App\Services\Currency;
use App\Services\TourContent;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Traveler-facing notice for a cancelled reservation. Never includes base
 * prices, fee percentages or Stripe internals.
 */
final class ItemCancelledMail extends Mailable
{
    public readonly string $subjectLine;

    public readonly string $bookingUrl;

    public readonly string $tourName;

    public readonly string $date;

    public readonly string $time;

    public readonly string $timezone;

    public readonly int $refundAmount;

    public readonly string $refundAmountFormatted;

    /** none | pending | completed | failed */
    public readonly string $refundStatus;

    public function __construct(
        public readonly Order $order,
        public readonly OrderItem $item,
        public readonly ?Refund $refund,
    ) {
        $locale = in_array($order->locale, ['es', 'en'], true) ? $order->locale : 'es';

        $this->locale($locale);

        $this->item->loadMissing(['departure.tour.translations']);

        $tour = $this->item->departure?->tour;
        $this->tourName = $tour === null
            ? ''
            : (TourContent::field($tour, 'name', $locale) ?? $tour->slug);

        $local = $this->item->departure?->starts_at?->copy()
            ->setTimezone($tour?->timezone ?? config('app.timezone'))
            ->locale($locale);

        $this->date = $local?->isoFormat('LL') ?? '';
        $this->time = $local?->format('H:i') ?? '';
        $this->timezone = (string) ($tour?->timezone ?? '');

        $this->refundAmount = (int) ($refund?->amount ?? 0);
        $this->refundAmountFormatted = Currency::format($this->refundAmount, (string) $order->moneda_codigo);
        $this->refundStatus = self::refundStatus($refund);

        $this->subjectLine = trans('mail.item_cancelled.subject', [
            'code' => $order->booking_code,
        ], $locale);

        $this->bookingUrl = route('checkout.success', [
            'locale' => $locale,
            'token' => $order->public_token,
        ]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.orders.item-cancelled',
            text: 'emails.orders.item-cancelled-text',
        );
    }

    private static function refundStatus(?Refund $refund): string
    {
        if ($refund === null || (int) $refund->amount < 1) {
            return 'none';
        }

        return match ($refund->estado_codigo) {
            'completado' => 'completed',
            'fallido' => 'failed',
            default => 'pending',
        };
    }
}

<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class InternalNewBookingMail extends Mailable
{
    public readonly string $subjectLine;

    /** Placeholder until the admin panel (L6a) defines its order route. */
    public readonly string $adminUrl;

    public function __construct(public readonly Order $order)
    {
        $locale = in_array($order->locale, ['es', 'en'], true) ? $order->locale : 'es';

        $this->locale($locale);

        $order->loadMissing([
            'items.lines.category.translations',
            'items.departure.tour.translations',
        ]);

        $this->subjectLine = trans('mail.internal_new_booking.subject', [
            'code' => $order->booking_code,
        ], $locale);

        $this->adminUrl = url('/admin/orders/'.$order->id);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.orders.internal-new-booking',
            text: 'emails.orders.internal-new-booking-text',
        );
    }
}

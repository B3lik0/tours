<?php

namespace App\Mail;

use App\Models\Order;
use App\Services\Checkout\TicketData;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class OrderConfirmationMail extends Mailable
{
    public readonly string $subjectLine;

    public readonly string $confirmationUrl;

    public readonly TicketData $ticket;

    public function __construct(public readonly Order $order)
    {
        $locale = in_array($order->locale, ['es', 'en'], true) ? $order->locale : 'es';

        $this->locale($locale);

        $order->loadMissing([
            'items.lines.category.translations',
            'items.departure.tour.translations',
            'items.departure.tour.warnings.translations',
        ]);

        $this->ticket = TicketData::fromOrder($order);

        $this->subjectLine = trans('mail.order_confirmation.subject', [
            'code' => $order->booking_code,
        ], $locale);

        $this->confirmationUrl = route('checkout.success', [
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
            view: 'emails.orders.confirmation',
            text: 'emails.orders.confirmation-text',
        );
    }
}

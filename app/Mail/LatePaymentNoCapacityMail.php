<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class LatePaymentNoCapacityMail extends Mailable
{
    public readonly string $subjectLine;

    public function __construct(public readonly Order $order)
    {
        $locale = in_array($order->locale, ['es', 'en'], true) ? $order->locale : 'es';

        $this->locale($locale);

        $this->subjectLine = trans('mail.late_payment.subject', [
            'code' => $order->booking_code,
        ], $locale);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.orders.late-payment',
            text: 'emails.orders.late-payment-text',
        );
    }
}

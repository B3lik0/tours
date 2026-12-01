<?php

namespace App\Mail;

use App\Models\Order;
use App\Services\Checkout\TicketData;
use App\Services\Invoice\InvoiceRequestData;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Internal invoice request (FAC-2). Reply-To is the invoice email so the team
 * can answer the traveler directly; the traveler never receives a copy.
 */
final class InvoiceRequestMail extends Mailable
{
    public readonly string $subjectLine;

    public readonly TicketData $ticket;

    public readonly string $taxRegimeName;

    public readonly string $cfdiUseName;

    public function __construct(
        public readonly Order $order,
        public readonly InvoiceRequestData $data,
    ) {
        $locale = in_array($order->locale, ['es', 'en'], true) ? $order->locale : 'es';

        $this->locale($locale);

        $this->ticket = TicketData::fromOrder($order, $locale, confirmedOnly: true);

        $this->subjectLine = trans('mail.invoice_request.subject', [
            'code' => $order->booking_code,
        ], $locale);

        $this->taxRegimeName = (string) config(
            'invoice.tax_regimes.'.$data->taxRegimeCode,
            $data->taxRegimeCode,
        );

        $this->cfdiUseName = (string) config(
            'invoice.cfdi_uses.'.$data->cfdiUseCode,
            $data->cfdiUseCode,
        );
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
            replyTo: [new Address($this->data->email)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.orders.invoice-request',
            text: 'emails.orders.invoice-request-text',
        );
    }
}

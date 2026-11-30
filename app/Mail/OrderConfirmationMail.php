<?php

namespace App\Mail;

use App\Models\Order;
use App\Services\Checkout\TicketData;
use App\Services\Voucher\VoucherPdf;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Log;
use Throwable;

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

    /**
     * A voucher problem must never block the confirmation email.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        try {
            $pdf = app(VoucherPdf::class)->render($this->order, $this->locale);
        } catch (Throwable $exception) {
            Log::error('Could not generate the voucher PDF attachment', [
                'order_id' => $this->order->id,
                'exception' => $exception,
            ]);

            return [];
        }

        return [
            Attachment::fromData(fn (): string => $pdf, 'voucher-'.$this->order->booking_code.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}

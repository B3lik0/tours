<?php

namespace App\Mail;

use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class OperationalAlertMail extends Mailable
{
    /**
     * @param  array<string, mixed>  $context  Already scrubbed by OperationalAlert.
     */
    public function __construct(
        public readonly string $code,
        public readonly string $title,
        public readonly string $severity,
        public readonly CarbonInterface $occurredAt,
        public readonly array $context,
        public readonly string $adminUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.alerts.subject', ['title' => $this->title]));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.alerts.operational-alert',
            text: 'emails.alerts.operational-alert-text',
        );
    }
}

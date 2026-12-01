<?php

namespace App\Services\Invoice;

use App\Mail\InvoiceRequestMail;
use App\Models\Order;
use App\Services\Content\SiteSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the invoice request to the team mailbox exactly once. Only the fact
 * and time of the request are stored; the fiscal data stays in the request and
 * in the outgoing email (FAC-2, FAC-3).
 */
final class InvoiceRequest
{
    public function available(Order $order): bool
    {
        return $order->estado_codigo === 'confirmada'
            && $order->items()->where('estado_codigo', 'confirmado')->exists();
    }

    public function recipient(): ?string
    {
        $settings = app(SiteSettings::class);

        $candidates = [
            $settings->get('billing_email'),
            $settings->get('internal_notice_email'),
            trim((string) config('mail.internal_to')),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return null;
    }

    public function submit(Order $order, InvoiceRequestData $data): void
    {
        if (! $this->claim($order)) {
            throw InvoiceRequestException::alreadyRequested();
        }

        $recipient = $this->recipient();

        if ($recipient === null) {
            $this->release($order);

            Log::warning('No billing mailbox is configured; the invoice request was not sent', [
                'order_id' => $order->id,
            ]);

            throw InvoiceRequestException::failed();
        }

        try {
            Mail::to($recipient)->send(new InvoiceRequestMail($order, $data));
        } catch (Throwable $exception) {
            $this->release($order);

            Log::error('Could not send the invoice request email', [
                'order_id' => $order->id,
                'exception' => $exception::class,
            ]);

            throw InvoiceRequestException::failed();
        }
    }

    /**
     * The conditional UPDATE is the concurrency guard: only the first request
     * may take the order, the rest see the already-requested state.
     */
    private function claim(Order $order): bool
    {
        return DB::table('order')
            ->where('id', $order->id)
            ->whereNull('invoice_requested_at')
            ->update([
                'invoice_requested_at' => now(),
                'updated_at' => now(),
            ]) === 1;
    }

    private function release(Order $order): void
    {
        DB::table('order')
            ->where('id', $order->id)
            ->whereNotNull('invoice_requested_at')
            ->update([
                'invoice_requested_at' => null,
                'updated_at' => now(),
            ]);
    }
}

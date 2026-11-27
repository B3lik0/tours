<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends the order emails synchronously (the production host has no queue
 * worker) and records each send so concurrent triggers cannot duplicate it.
 */
final class OrderMailer
{
    public function sendConfirmation(Order $order): bool
    {
        if (! $this->isCurrent($order, 'confirmada') || $order->confirmation_email_sent_at !== null) {
            return false;
        }

        if (! OrderMailState::claimConfirmation($order)) {
            return false;
        }

        try {
            Mail::to($order->contact_email)->send(new OrderConfirmationMail($order));
        } catch (Throwable $exception) {
            Log::error('Could not send the order confirmation email', [
                'order_id' => $order->id,
                'exception' => $exception,
            ]);

            return false;
        }

        OrderMailState::markConfirmationSent($order);

        return true;
    }

    public function sendInternalNotice(Order $order): bool
    {
        $recipient = $this->internalRecipient();

        if ($recipient === null) {
            Log::warning('MAIL_INTERNAL_TO is not configured; skipping the internal booking notice', [
                'order_id' => $order->id,
            ]);

            return false;
        }

        if (! $this->isCurrent($order, 'confirmada') || $order->internal_notice_sent_at !== null) {
            return false;
        }

        if (! OrderMailState::claimInternalNotice($order)) {
            return false;
        }

        try {
            Mail::to($recipient)->send(new InternalNewBookingMail($order));
        } catch (Throwable $exception) {
            OrderMailState::releaseInternalNotice($order);

            Log::error('Could not send the internal booking notice', [
                'order_id' => $order->id,
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }

    public function sendLatePayment(Order $order): bool
    {
        if (! $this->isCurrent($order, 'pagada_sin_cupo') || $order->late_payment_email_sent_at !== null) {
            return false;
        }

        if (! OrderMailState::claimLatePayment($order)) {
            return false;
        }

        try {
            $pending = Mail::to($order->contact_email);
            $recipient = $this->internalRecipient();

            if ($recipient === null) {
                Log::warning('MAIL_INTERNAL_TO is not configured; sending the late-payment email without the internal copy', [
                    'order_id' => $order->id,
                ]);
            } else {
                $pending->bcc($recipient);
            }

            $pending->send(new LatePaymentNoCapacityMail($order));
        } catch (Throwable $exception) {
            OrderMailState::releaseLatePayment($order);

            Log::error('Could not send the late-payment email', [
                'order_id' => $order->id,
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }

    public function internalRecipient(): ?string
    {
        $recipient = trim((string) config('mail.internal_to'));

        return $recipient === '' ? null : $recipient;
    }

    private function isCurrent(Order $order, string $state): bool
    {
        $order->refresh();

        return $order->estado_codigo === $state;
    }
}

<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use App\Services\Content\SiteSettings;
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

    /**
     * Traveler notice for a cancelled order item. The atomic claim makes
     * concurrent triggers (listener + scheduler) send exactly one email.
     */
    public function sendItemCancelled(OrderItem $item, bool $byCustomer = true): bool
    {
        $item->refresh();

        if ($item->estado_codigo !== 'cancelado' || $item->cancellation_email_sent_at !== null) {
            return false;
        }

        if (! OrderMailState::claimItemCancellation($item)) {
            return false;
        }

        $order = $item->order()->first();

        if ($order === null) {
            Log::error('Could not send the item cancellation email: the order is missing', [
                'order_item_id' => $item->id,
            ]);

            return false;
        }

        try {
            Mail::to($order->contact_email)->send(
                new ItemCancelledMail($order, $item, $this->latestItemRefund($item))
            );
        } catch (Throwable $exception) {
            Log::error('Could not send the item cancellation email', [
                'order_item_id' => $item->id,
                'exception' => $exception,
            ]);

            return false;
        }

        OrderMailState::markItemCancellationSent($item);

        return true;
    }

    /**
     * Internal copy for the team. The sent_at column doubles as the claim
     * marker and is released when the send fails so the scheduler retries.
     */
    public function sendInternalItemCancelled(OrderItem $item, ?bool $byCustomer = null): bool
    {
        $recipient = $this->internalRecipient();

        if ($recipient === null) {
            Log::warning('MAIL_INTERNAL_TO is not configured; skipping the internal cancellation notice', [
                'order_item_id' => $item->id,
            ]);

            return false;
        }

        $item->refresh();

        if ($item->estado_codigo !== 'cancelado' || $item->cancellation_internal_notice_sent_at !== null) {
            return false;
        }

        if (! OrderMailState::claimInternalItemCancellation($item)) {
            return false;
        }

        $order = $item->order()->first();

        if ($order === null) {
            OrderMailState::releaseInternalItemCancellation($item);

            Log::error('Could not send the internal cancellation notice: the order is missing', [
                'order_item_id' => $item->id,
            ]);

            return false;
        }

        $refund = $this->latestItemRefund($item);

        try {
            Mail::to($recipient)->send(new InternalItemCancelledMail(
                $order,
                $item,
                $refund,
                $byCustomer ?? ($refund?->reason === 'customer_requested'),
            ));
        } catch (Throwable $exception) {
            OrderMailState::releaseInternalItemCancellation($item);

            Log::error('Could not send the internal cancellation notice', [
                'order_item_id' => $item->id,
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }

    public function internalRecipient(): ?string
    {
        $recipient = trim((string) app(SiteSettings::class)->get(
            'internal_notice_email',
            (string) config('mail.internal_to'),
        ));

        return $recipient === '' ? null : $recipient;
    }

    private function latestItemRefund(OrderItem $item): ?Refund
    {
        return Refund::query()
            ->where('order_item_id', $item->id)
            ->orderByDesc('id')
            ->first();
    }

    private function isCurrent(Order $order, string $state): bool
    {
        $order->refresh();

        return $order->estado_codigo === $state;
    }
}

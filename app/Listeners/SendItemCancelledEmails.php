<?php

namespace App\Listeners;

use App\Events\OrderItemCancelled;
use App\Mail\OrderMailer;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends the two cancellation emails after the cancellation commits. Each send
 * is isolated: a failure in one never blocks the other.
 */
final class SendItemCancelledEmails implements ShouldHandleEventsAfterCommit
{
    public function __construct(private readonly OrderMailer $mailer) {}

    public function handle(OrderItemCancelled $event): void
    {
        try {
            $this->mailer->sendItemCancelled($event->item, $event->byCustomer);
        } catch (Throwable $exception) {
            Log::error('The item cancellation email listener failed', [
                'order_item_id' => $event->item->id,
                'exception' => $exception,
            ]);
        }

        try {
            $this->mailer->sendInternalItemCancelled($event->item, $event->byCustomer);
        } catch (Throwable $exception) {
            Log::error('The internal item cancellation notice listener failed', [
                'order_item_id' => $event->item->id,
                'exception' => $exception,
            ]);
        }
    }
}

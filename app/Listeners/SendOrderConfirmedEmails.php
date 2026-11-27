<?php

namespace App\Listeners;

use App\Events\OrderConfirmed;
use App\Mail\OrderMailer;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs after the webhook transaction commits and never lets an email failure
 * break the webhook response.
 */
final class SendOrderConfirmedEmails implements ShouldHandleEventsAfterCommit
{
    public function __construct(private readonly OrderMailer $mailer) {}

    public function handle(OrderConfirmed $event): void
    {
        try {
            $this->mailer->sendConfirmation($event->order);
        } catch (Throwable $exception) {
            Log::error('The order confirmation email listener failed', [
                'order_id' => $event->order->id,
                'exception' => $exception,
            ]);
        }

        try {
            $this->mailer->sendInternalNotice($event->order);
        } catch (Throwable $exception) {
            Log::error('The internal booking notice listener failed', [
                'order_id' => $event->order->id,
                'exception' => $exception,
            ]);
        }
    }
}

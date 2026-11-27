<?php

namespace App\Listeners;

use App\Events\OrderPaidWithoutCapacity;
use App\Mail\OrderMailer;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Log;
use Throwable;

final class SendLatePaymentEmail implements ShouldHandleEventsAfterCommit
{
    public function __construct(private readonly OrderMailer $mailer) {}

    public function handle(OrderPaidWithoutCapacity $event): void
    {
        try {
            $this->mailer->sendLatePayment($event->order);
        } catch (Throwable $exception) {
            Log::error('The late-payment email listener failed', [
                'order_id' => $event->order->id,
                'exception' => $exception,
            ]);
        }
    }
}

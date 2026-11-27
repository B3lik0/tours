<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Atomic claims for one-shot order emails. The conditional UPDATE is the
 * concurrency guard: only the process that updates a row may send it.
 */
final class OrderMailState
{
    public const RETRY_BACKOFF_SECONDS = 120;

    public const MAX_ATTEMPTS = 5;

    public static function claimConfirmation(Order $order): bool
    {
        return DB::table('order')
            ->where('id', $order->id)
            ->whereNull('confirmation_email_sent_at')
            ->where('confirmation_email_attempts', '<', self::MAX_ATTEMPTS)
            ->where(function ($query) {
                $query->whereNull('confirmation_email_last_attempt_at')
                    ->orWhere('confirmation_email_last_attempt_at', '<=', now()->subSeconds(self::RETRY_BACKOFF_SECONDS));
            })
            ->update([
                'confirmation_email_attempts' => DB::raw('confirmation_email_attempts + 1'),
                'confirmation_email_last_attempt_at' => now(),
            ]) === 1;
    }

    public static function markConfirmationSent(Order $order): void
    {
        DB::table('order')
            ->where('id', $order->id)
            ->update(['confirmation_email_sent_at' => now()]);
    }

    /**
     * Emails without an attempts counter use their sent_at column as the claim
     * marker; it is released when the send fails so the scheduler retries.
     */
    public static function claimInternalNotice(Order $order): bool
    {
        return DB::table('order')
            ->where('id', $order->id)
            ->whereNull('internal_notice_sent_at')
            ->update(['internal_notice_sent_at' => now(), 'updated_at' => now()]) === 1;
    }

    public static function releaseInternalNotice(Order $order): void
    {
        DB::table('order')
            ->where('id', $order->id)
            ->update(['internal_notice_sent_at' => null, 'updated_at' => now()]);
    }

    public static function claimLatePayment(Order $order): bool
    {
        return DB::table('order')
            ->where('id', $order->id)
            ->whereNull('late_payment_email_sent_at')
            ->update(['late_payment_email_sent_at' => now(), 'updated_at' => now()]) === 1;
    }

    public static function releaseLatePayment(Order $order): void
    {
        DB::table('order')
            ->where('id', $order->id)
            ->update(['late_payment_email_sent_at' => null, 'updated_at' => now()]);
    }
}

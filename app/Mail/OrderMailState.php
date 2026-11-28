<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\OrderItem;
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

    /**
     * Cancellation emails use their own per-item claim. The attempts counter
     * and backoff make the scheduler retry without duplicating a send.
     */
    public static function claimItemCancellation(OrderItem $item): bool
    {
        return DB::table('order_item')
            ->where('id', $item->id)
            ->whereNull('cancellation_email_sent_at')
            ->where('cancellation_email_attempts', '<', self::MAX_ATTEMPTS)
            ->where(function ($query) {
                $query->whereNull('cancellation_email_last_attempt_at')
                    ->orWhere('cancellation_email_last_attempt_at', '<=', now()->subSeconds(self::RETRY_BACKOFF_SECONDS));
            })
            ->update([
                'cancellation_email_attempts' => DB::raw('cancellation_email_attempts + 1'),
                'cancellation_email_last_attempt_at' => now(),
            ]) === 1;
    }

    public static function markItemCancellationSent(OrderItem $item): void
    {
        DB::table('order_item')
            ->where('id', $item->id)
            ->update(['cancellation_email_sent_at' => now()]);
    }

    public static function claimInternalItemCancellation(OrderItem $item): bool
    {
        return DB::table('order_item')
            ->where('id', $item->id)
            ->whereNull('cancellation_internal_notice_sent_at')
            ->update(['cancellation_internal_notice_sent_at' => now()]) === 1;
    }

    public static function releaseInternalItemCancellation(OrderItem $item): void
    {
        DB::table('order_item')
            ->where('id', $item->id)
            ->update(['cancellation_internal_notice_sent_at' => null]);
    }
}

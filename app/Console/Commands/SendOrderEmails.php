<?php

namespace App\Console\Commands;

use App\Mail\OrderMailer;
use App\Mail\OrderMailState;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Alerts\OperationalAlert;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class SendOrderEmails extends Command
{
    private const BATCH_SIZE = 50;

    protected $signature = 'orders:send-emails';

    protected $description = 'Retry pending order confirmation, internal notice and late-payment emails';

    public function handle(OrderMailer $mailer): int
    {
        $cutoff = now()->subDay();
        $backoff = now()->subSeconds(OrderMailState::RETRY_BACKOFF_SECONDS);

        $confirmationSent = 0;
        $noticeSent = 0;
        $latePaymentSent = 0;
        $cancellationSent = 0;
        $internalCancellationSent = 0;

        foreach ($this->pendingConfirmations($cutoff, $backoff) as $order) {
            if ($mailer->sendConfirmation($order)) {
                $confirmationSent++;
            }
        }

        if ($mailer->internalRecipient() === null) {
            Log::warning('MAIL_INTERNAL_TO is not configured; skipping pending internal booking notices');
        } else {
            foreach ($this->pendingNotices($cutoff, $backoff) as $order) {
                if ($mailer->sendInternalNotice($order)) {
                    $noticeSent++;
                }
            }
        }

        foreach ($this->pendingLatePayments($cutoff, $backoff) as $order) {
            if ($mailer->sendLatePayment($order)) {
                $latePaymentSent++;
            }
        }

        foreach ($this->pendingCancellations($cutoff, $backoff) as $item) {
            if ($mailer->sendItemCancelled($item)) {
                $cancellationSent++;
            }
        }

        if ($mailer->internalRecipient() === null) {
            Log::warning('MAIL_INTERNAL_TO is not configured; skipping pending internal cancellation notices');
        } else {
            foreach ($this->pendingInternalCancellations($cutoff, $backoff) as $item) {
                if ($mailer->sendInternalItemCancelled($item)) {
                    $internalCancellationSent++;
                }
            }
        }

        $this->logExhausted($cutoff);
        $this->logExhaustedCancellations($cutoff);

        $this->info("Sent {$confirmationSent} confirmation(s), {$noticeSent} internal notice(s), {$latePaymentSent} late-payment email(s).");
        $this->info("Sent {$cancellationSent} cancellation email(s), {$internalCancellationSent} internal cancellation notice(s).");

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, Order>
     */
    private function pendingConfirmations(Carbon $cutoff, Carbon $backoff): Collection
    {
        return Order::query()
            ->where('estado_codigo', 'confirmada')
            ->whereNull('confirmation_email_sent_at')
            ->where('confirmation_email_attempts', '<', OrderMailState::MAX_ATTEMPTS)
            ->where('created_at', '>', $cutoff)
            ->where(fn ($query) => $query
                ->whereNull('confirmation_email_last_attempt_at')
                ->orWhere('confirmation_email_last_attempt_at', '<=', $backoff))
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get();
    }

    /**
     * @return Collection<int, Order>
     */
    private function pendingNotices(Carbon $cutoff, Carbon $backoff): Collection
    {
        return Order::query()
            ->where('estado_codigo', 'confirmada')
            ->whereNull('internal_notice_sent_at')
            ->where('created_at', '>', $cutoff)
            ->where('updated_at', '<=', $backoff)
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get();
    }

    /**
     * @return Collection<int, Order>
     */
    private function pendingLatePayments(Carbon $cutoff, Carbon $backoff): Collection
    {
        return Order::query()
            ->where('estado_codigo', 'pagada_sin_cupo')
            ->whereNull('late_payment_email_sent_at')
            ->where('created_at', '>', $cutoff)
            ->where('updated_at', '<=', $backoff)
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get();
    }

    /**
     * @return Collection<int, OrderItem>
     */
    private function pendingCancellations(Carbon $cutoff, Carbon $backoff): Collection
    {
        return OrderItem::query()
            ->where('estado_codigo', 'cancelado')
            ->whereNull('cancellation_email_sent_at')
            ->where('cancellation_email_attempts', '<', OrderMailState::MAX_ATTEMPTS)
            ->where('updated_at', '>', $cutoff)
            ->where(fn ($query) => $query
                ->whereNull('cancellation_email_last_attempt_at')
                ->orWhere('cancellation_email_last_attempt_at', '<=', $backoff))
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get();
    }

    /**
     * @return Collection<int, OrderItem>
     */
    private function pendingInternalCancellations(Carbon $cutoff, Carbon $backoff): Collection
    {
        return OrderItem::query()
            ->where('estado_codigo', 'cancelado')
            ->whereNull('cancellation_internal_notice_sent_at')
            ->where('updated_at', '>', $cutoff)
            ->where('updated_at', '<=', $backoff)
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get();
    }

    /**
     * shortcut: an exhausted row is logged on every run until an operator acts;
     * add a failed_at column if that becomes noisy.
     */
    private function logExhausted(Carbon $cutoff): void
    {
        $confirmations = Order::query()
            ->where('estado_codigo', 'confirmada')
            ->whereNull('confirmation_email_sent_at')
            ->where(fn ($query) => $query
                ->where('confirmation_email_attempts', '>=', OrderMailState::MAX_ATTEMPTS)
                ->orWhere('created_at', '<=', $cutoff))
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->pluck('id');

        foreach ($confirmations as $orderId) {
            Log::error('Giving up on the order confirmation email', [
                'order_id' => $orderId,
            ]);

            app(OperationalAlert::class)->notify(
                'email.confirmation_exhausted',
                __('admin.alerts.codes.email_confirmation_exhausted'),
                ['order_id' => $orderId],
                'warning',
            );
        }

        if (config('mail.internal_to') !== null && trim((string) config('mail.internal_to')) !== '') {
            $notices = Order::query()
                ->where('estado_codigo', 'confirmada')
                ->whereNull('internal_notice_sent_at')
                ->where('created_at', '<=', $cutoff)
                ->orderBy('id')
                ->limit(self::BATCH_SIZE)
                ->pluck('id');

            foreach ($notices as $orderId) {
                Log::error('Giving up on the internal booking notice', [
                    'order_id' => $orderId,
                ]);
            }
        }

        $latePayments = Order::query()
            ->where('estado_codigo', 'pagada_sin_cupo')
            ->whereNull('late_payment_email_sent_at')
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->pluck('id');

        foreach ($latePayments as $orderId) {
            Log::error('Giving up on the late-payment email', [
                'order_id' => $orderId,
            ]);
        }
    }

    private function logExhaustedCancellations(Carbon $cutoff): void
    {
        $cancellations = OrderItem::query()
            ->where('estado_codigo', 'cancelado')
            ->whereNull('cancellation_email_sent_at')
            ->where(fn ($query) => $query
                ->where('cancellation_email_attempts', '>=', OrderMailState::MAX_ATTEMPTS)
                ->orWhere('updated_at', '<=', $cutoff))
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->pluck('id');

        foreach ($cancellations as $itemId) {
            Log::error('Giving up on the item cancellation email', [
                'order_item_id' => $itemId,
            ]);
        }

        if (config('mail.internal_to') === null || trim((string) config('mail.internal_to')) === '') {
            return;
        }

        $notices = OrderItem::query()
            ->where('estado_codigo', 'cancelado')
            ->whereNull('cancellation_internal_notice_sent_at')
            ->where('updated_at', '<=', $cutoff)
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->pluck('id');

        foreach ($notices as $itemId) {
            Log::error('Giving up on the internal cancellation notice', [
                'order_item_id' => $itemId,
            ]);
        }
    }
}

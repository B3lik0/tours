<?php

namespace App\Console\Commands;

use App\Models\OperationalAlert as OperationalAlertRecord;
use App\Models\Refund;
use App\Services\Alerts\OperationalAlert;
use App\Services\Orders\RefundService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Retries refunds whose Stripe outcome was unknown. The refund row keeps its
 * idempotency key, so a retry can never create a second refund; the row lock
 * and the state re-check make concurrent runs harmless.
 */
class RetryPendingRefunds extends Command
{
    public const CHUNK_SIZE = 25;

    public const MAX_ATTEMPTS = 10;

    public const MAX_AGE_DAYS = 7;

    public const STUCK_AFTER_HOURS = 24;

    protected $signature = 'refunds:retry-pending';

    protected $description = 'Retry pending refunds with the same Stripe idempotency key';

    public function handle(RefundService $refunds, OperationalAlert $alerts): int
    {
        $ids = Refund::query()
            ->where('estado_codigo', 'pendiente')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->where('created_at', '>=', now()->subDays(self::MAX_AGE_DAYS))
            ->where('retry_count', '<', self::MAX_ATTEMPTS)
            ->orderBy('id')
            ->limit(self::CHUNK_SIZE)
            ->pluck('id');

        $retried = 0;

        foreach ($ids as $id) {
            $refund = DB::transaction(function () use ($id): ?Refund {
                $locked = Refund::query()->lockForUpdate()->find($id);

                if ($locked === null || $locked->estado_codigo !== 'pendiente' || (int) $locked->retry_count >= self::MAX_ATTEMPTS) {
                    return null;
                }

                $locked->forceFill(['retry_count' => (int) $locked->retry_count + 1])->save();

                return $locked;
            });

            if ($refund === null) {
                continue;
            }

            $retried++;

            try {
                $refunds->execute($refund);
            } catch (Throwable $exception) {
                Log::warning('Pending refund retry failed; it may be retried again', [
                    'refund_id' => $refund->id,
                    'order_id' => $refund->order_id,
                    'error' => $exception::class,
                ]);
            }

            $refund->refresh();

            $this->alertIfStuck($refund, $alerts);
        }

        $this->info("Retried {$retried} pending refund(s).");

        return self::SUCCESS;
    }

    private function alertIfStuck(Refund $refund, OperationalAlert $alerts): void
    {
        if ($refund->estado_codigo !== 'pendiente') {
            return;
        }

        $attemptsExhausted = (int) $refund->retry_count >= self::MAX_ATTEMPTS;
        $tooOld = $refund->created_at !== null
            && $refund->created_at->lte(now()->subHours(self::STUCK_AFTER_HOURS));

        if (! $attemptsExhausted && ! $tooOld) {
            return;
        }

        try {
            $alreadyAlerted = OperationalAlertRecord::query()
                ->where('code', 'refund.stuck_pending')
                ->where('dedupe_key', (string) $refund->id)
                ->where('occurred_at', '>=', now()->subHours(self::STUCK_AFTER_HOURS))
                ->exists();
        } catch (Throwable) {
            $alreadyAlerted = false;
        }

        if ($alreadyAlerted) {
            return;
        }

        $alerts->notify('refund.stuck_pending', __('admin.alerts.codes.refund_stuck_pending'), [
            'refund_id' => $refund->id,
            'order_id' => $refund->order_id,
            'amount' => (int) $refund->amount,
            'currency' => $refund->moneda_codigo,
            'retry_count' => (int) $refund->retry_count,
            'age_hours' => $refund->created_at === null ? null : (int) $refund->created_at->diffInHours(now()),
        ], 'critical');
    }
}

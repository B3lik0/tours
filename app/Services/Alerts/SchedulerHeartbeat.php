<?php

namespace App\Services\Alerts;

use App\Models\OperationalAlert as OperationalAlertRecord;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Writes the scheduler heartbeat and lets the health endpoint and the admin
 * dashboard notice a dead cron, which cannot alert about itself.
 */
final class SchedulerHeartbeat
{
    public const CACHE_KEY = 'scheduler:heartbeat';

    public const STALE_AFTER_SECONDS = 600;

    public const ALERT_DEDUPE_MINUTES = 60;

    public static function touch(): void
    {
        Cache::store('database')->put(self::CACHE_KEY, now()->getTimestamp(), now()->addHour());
    }

    public static function ageSeconds(): ?int
    {
        try {
            $timestamp = Cache::store('database')->get(self::CACHE_KEY);
        } catch (Throwable) {
            return null;
        }

        if (! is_numeric($timestamp)) {
            return null;
        }

        return max(0, now()->getTimestamp() - (int) $timestamp);
    }

    public static function isStale(): bool
    {
        $age = self::ageSeconds();

        return $age === null || $age > self::STALE_AFTER_SECONDS;
    }

    /**
     * Raises scheduler.stale at most once per hour, whether requested by the
     * health endpoint or by the dashboard widget.
     */
    public static function alertIfStale(): void
    {
        try {
            if (! self::isStale()) {
                return;
            }

            $recent = OperationalAlertRecord::query()
                ->where('code', 'scheduler.stale')
                ->where('occurred_at', '>=', now()->subMinutes(self::ALERT_DEDUPE_MINUTES))
                ->exists();

            if ($recent) {
                return;
            }

            $age = self::ageSeconds();

            app(OperationalAlert::class)->notify(
                'scheduler.stale',
                __('admin.alerts.codes.scheduler_stale'),
                [
                    'dedupe_key' => 'scheduler',
                    'age_seconds' => $age,
                    'stale_after_seconds' => self::STALE_AFTER_SECONDS,
                ],
                'critical',
            );
        } catch (Throwable $exception) {
            try {
                Log::warning('Could not raise the scheduler.stale alert', [
                    'error' => $exception::class,
                ]);
            } catch (Throwable) {
                // Never break the request that noticed the stale heartbeat.
            }
        }
    }
}

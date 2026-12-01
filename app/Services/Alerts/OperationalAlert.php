<?php

namespace App\Services\Alerts;

use App\Mail\OperationalAlertMail;
use App\Models\OperationalAlert as OperationalAlertRecord;
use App\Services\Content\SiteSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Operational alarms for the money flows. The site has no error service, so
 * every alert is logged, stored in the panel and emailed to the team mailbox.
 *
 * This class is deliberately defensive: it never throws, never changes money
 * rows and never lets a mailer or database failure reach its caller.
 */
final class OperationalAlert
{
    public const EMAIL_DEDUPE_MINUTES = 30;

    public const EMAIL_HOURLY_CAP = 20;

    private const SEVERITIES = ['info', 'warning', 'error', 'critical'];

    private const EMAIL_DEDUPE_CACHE_PREFIX = 'alerts:email:';

    private const EMAIL_HOURLY_CACHE_PREFIX = 'alerts:emails:';

    /**
     * @param  array<string, mixed>  $context
     */
    public function notify(string $code, string $title, array $context = [], string $severity = 'error'): void
    {
        try {
            $severity = in_array($severity, self::SEVERITIES, true) ? $severity : 'error';
            $context = $this->scrub($context);
            $dedupeKey = $this->dedupeKey($context);
            $occurredAt = now();

            $this->writeLog($code, $title, $severity, $dedupeKey, $context);
            $this->store($code, $title, $severity, $dedupeKey, $context, $occurredAt);
            $this->sendEmail($code, $title, $severity, $dedupeKey, $context, $occurredAt);
        } catch (Throwable $exception) {
            $this->warn('Operational alert could not be processed', [
                'code' => $code,
                'error' => $exception::class,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function writeLog(string $code, string $title, string $severity, ?string $dedupeKey, array $context): void
    {
        try {
            Log::log($severity, 'Operational alert: '.$code, [
                'code' => $code,
                'title' => $title,
                'severity' => $severity,
                'dedupe_key' => $dedupeKey,
                'context' => $context,
            ]);
        } catch (Throwable $exception) {
            $this->warn('Operational alert could not be written to the log', [
                'code' => $code,
                'error' => $exception::class,
            ]);
        }
    }

    /**
     * Repeats of the same open alert increment its counter instead of adding a
     * row per hit; after it is resolved the next occurrence starts a new row.
     *
     * @param  array<string, mixed>  $context
     */
    private function store(
        string $code,
        string $title,
        string $severity,
        ?string $dedupeKey,
        array $context,
        CarbonInterface $occurredAt,
    ): void {
        try {
            $existing = OperationalAlertRecord::query()
                ->where('code', $code)
                ->whereNull('resolved_at')
                ->when(
                    $dedupeKey === null,
                    fn ($query) => $query->whereNull('dedupe_key'),
                    fn ($query) => $query->where('dedupe_key', $dedupeKey),
                )
                ->orderByDesc('id')
                ->first();

            if ($existing !== null) {
                $existing->forceFill([
                    'title' => $title,
                    'severity' => $severity,
                    'context' => $context,
                    'occurred_at' => $occurredAt,
                    'occurrences' => (int) $existing->occurrences + 1,
                ])->save();

                return;
            }

            OperationalAlertRecord::query()->create([
                'code' => $code,
                'severity' => $severity,
                'title' => $title,
                'context' => $context,
                'dedupe_key' => $dedupeKey,
                'occurrences' => 1,
                'occurred_at' => $occurredAt,
            ]);
        } catch (Throwable $exception) {
            $this->warn('Operational alert could not be stored', [
                'code' => $code,
                'error' => $exception::class,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function sendEmail(
        string $code,
        string $title,
        string $severity,
        ?string $dedupeKey,
        array $context,
        CarbonInterface $occurredAt,
    ): void {
        try {
            // Hooks inside a money transaction must not hold its row locks while
            // SMTP answers; the email goes out after the commit. Tests keep it
            // synchronous because RefreshDatabase never commits its wrapper.
            if (DB::transactionLevel() > 0 && ! app()->runningUnitTests()) {
                DB::afterCommit(fn () => $this->sendEmail($code, $title, $severity, $dedupeKey, $context, $occurredAt));

                return;
            }

            $recipient = $this->recipient();

            if ($recipient === null) {
                $this->warn('Operational alert email skipped: no internal recipient configured', [
                    'code' => $code,
                ]);

                return;
            }

            if (! $this->belowHourlyCap()) {
                return;
            }

            $dedupeCacheKey = self::EMAIL_DEDUPE_CACHE_PREFIX.hash('sha256', $code.'|'.($dedupeKey ?? ''));
            $seconds = self::EMAIL_DEDUPE_MINUTES * 60;

            // The claim is taken before sending so concurrent hits cannot both email.
            if (! Cache::add($dedupeCacheKey, true, now()->addSeconds($seconds))) {
                return;
            }

            Mail::to($recipient)->send(new OperationalAlertMail(
                code: $code,
                title: $title,
                severity: $severity,
                occurredAt: $occurredAt,
                context: $context,
                adminUrl: url('/admin'),
            ));

            Cache::increment($this->hourlyCacheKey());
        } catch (Throwable $exception) {
            $this->warn('Operational alert email could not be sent', [
                'code' => $code,
                'error' => $exception::class,
            ]);
        }
    }

    private function recipient(): ?string
    {
        $recipient = trim((string) app(SiteSettings::class)->get(
            'internal_notice_email',
            (string) config('mail.internal_to'),
        ));

        return $recipient === '' ? null : $recipient;
    }

    private function belowHourlyCap(): bool
    {
        $key = $this->hourlyCacheKey();

        Cache::add($key, 0, now()->addHour());

        return (int) Cache::get($key, 0) < self::EMAIL_HOURLY_CAP;
    }

    private function hourlyCacheKey(): string
    {
        return self::EMAIL_HOURLY_CACHE_PREFIX.now()->format('YmdH');
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function dedupeKey(array $context): ?string
    {
        foreach (['dedupe_key', 'refund_id', 'order_id', 'booking_code', 'event_id'] as $key) {
            $value = $context[$key] ?? null;

            if (is_scalar($value) && trim((string) $value) !== '') {
                return Str::limit((string) $value, 190, '');
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function scrub(array $context): array
    {
        return (new AlertContextScrubber)->scrub($context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function warn(string $message, array $context): void
    {
        try {
            Log::warning($message, $context);
        } catch (Throwable) {
            // Logging itself must never break the caller.
        }
    }
}

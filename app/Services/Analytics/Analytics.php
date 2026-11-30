<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsEvent;
use App\Services\Currency;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * First-party funnel events. No cookies, no IP and no user agent are stored:
 * the visitor is only an HMAC of the session id (or of the order id for the
 * webhook, which has no browser session).
 */
final class Analytics
{
    public const TOUR_VIEW = 'tour_view';

    public const CHECKOUT_START = 'checkout_start';

    public const PAYMENT_COMPLETED = 'payment_completed';

    public const VIEW_DEDUPLICATION_MINUTES = 30;

    /**
     * @param  array{tour_id?: int|null, order_id?: int|null, locale?: string|null, moneda_codigo?: string|null, visitor_hash?: string|null}  $context
     */
    public function record(string $type, array $context = []): void
    {
        try {
            if ($this->mustSkip()) {
                return;
            }

            $visitorHash = $this->visitorHash($context['visitor_hash'] ?? null);

            if ($type === self::TOUR_VIEW && ! empty($context['tour_id'])) {
                $key = "analytics:tour-view:{$visitorHash}:{$context['tour_id']}";

                if (! Cache::add($key, true, now()->addMinutes(self::VIEW_DEDUPLICATION_MINUTES))) {
                    return;
                }
            }

            if ($type === self::PAYMENT_COMPLETED && ! empty($context['order_id'])) {
                $alreadyRecorded = AnalyticsEvent::query()
                    ->where('tipo_evento_codigo', self::PAYMENT_COMPLETED)
                    ->where('order_id', $context['order_id'])
                    ->exists();

                if ($alreadyRecorded) {
                    return;
                }
            }

            AnalyticsEvent::query()->create([
                'tipo_evento_codigo' => $type,
                'occurred_at' => now(),
                'tour_id' => $context['tour_id'] ?? null,
                'order_id' => $context['order_id'] ?? null,
                'visitor_hash' => $visitorHash,
                'locale' => $this->locale($context['locale'] ?? null),
                'moneda_codigo' => $this->currency($context['moneda_codigo'] ?? null),
            ]);
        } catch (Throwable $exception) {
            Log::debug('Analytics event could not be recorded', [
                'type' => $type,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    private function mustSkip(): bool
    {
        $user = auth()->user();

        if ($user !== null && $user->hasRole('admin', 'staff')) {
            return true;
        }

        $userAgent = (string) request()->userAgent();

        return $userAgent !== '' && preg_match('/bot|crawl|spider|slurp|preview|headless/i', $userAgent) === 1;
    }

    private function visitorHash(?string $provided): string
    {
        if (is_string($provided) && $provided !== '') {
            return $provided;
        }

        $sessionId = request()->hasSession() ? (string) request()->session()->getId() : '';

        return hash_hmac('sha256', $sessionId !== '' ? $sessionId : 'session:none', (string) config('app.key'));
    }

    private function locale(?string $locale): string
    {
        $locale ??= app()->getLocale();

        return in_array($locale, ['es', 'en'], true) ? $locale : 'es';
    }

    private function currency(?string $currency): ?string
    {
        if (is_string($currency) && Currency::isValid($currency)) {
            return strtoupper($currency);
        }

        if (! request()->hasSession()) {
            return null;
        }

        return Currency::current();
    }
}

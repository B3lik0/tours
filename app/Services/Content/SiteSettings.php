<?php

namespace App\Services\Content;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

/**
 * Reads the site settings the team edits in the panel. A setting that was
 * never saved falls back to config/site.php or the matching mail setting.
 */
final class SiteSettings
{
    private const CACHE_KEY = 'site:settings';

    private const CACHE_MINUTES = 60;

    private const CONFIG_DEFAULTS = [
        'contact_email' => 'site.contact.email',
        'contact_phone' => 'site.contact.phone',
        'whatsapp_number' => 'site.contact.whatsapp',
        'facebook_url' => 'site.social.facebook',
        'instagram_url' => 'site.social.instagram',
        'billing_email' => 'site.billing_email',
    ];

    public const KEYS = [
        'contact_email',
        'contact_phone',
        'whatsapp_number',
        'facebook_url',
        'instagram_url',
        'internal_notice_email',
        'billing_email',
    ];

    public function get(string $key, ?string $default = null): ?string
    {
        $stored = $this->values()[$key] ?? null;

        if (is_string($stored) && trim($stored) !== '') {
            return trim($stored);
        }

        return $default ?? $this->configDefault($key);
    }

    /**
     * WhatsApp is displayed as typed but linked with digits only.
     */
    public function whatsappNumber(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->get('whatsapp_number')) ?? '';

        return $digits === '' ? null : $digits;
    }

    public function whatsappUrl(): ?string
    {
        $number = $this->whatsappNumber();

        return $number === null ? null : "https://wa.me/{$number}";
    }

    /**
     * @return array<string, string|null>
     */
    private function values(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes(self::CACHE_MINUTES),
            fn (): array => SiteSetting::query()->pluck('value', 'key')->all(),
        );
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function configDefault(string $key): ?string
    {
        if ($key === 'internal_notice_email') {
            $value = trim((string) config('mail.internal_to'));

            return $value === '' ? null : $value;
        }

        $configKey = self::CONFIG_DEFAULTS[$key] ?? null;

        if ($configKey === null) {
            return null;
        }

        $value = config($configKey);

        return $value === null || trim((string) $value) === '' ? null : trim((string) $value);
    }
}

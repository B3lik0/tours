<?php

namespace App\Services\Content;

use App\Models\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Resolves a CMS page for the public site: published pages first, then the
 * other language, otherwise the caller keeps the provisional translation text.
 */
final class PageContent
{
    private const CACHE_MINUTES = 60;

    /**
     * @return array{title: ?string, body: string, description: ?string, updated_at: ?string, locale: string}|null
     */
    public function content(string $slug, ?string $locale = null): ?array
    {
        $locale = self::normalizeLocale($locale);

        return Cache::remember(
            self::key($slug, $locale),
            now()->addMinutes(self::CACHE_MINUTES),
            function () use ($slug, $locale): ?array {
                $page = Page::query()
                    ->with('translations')
                    ->where('slug', $slug)
                    ->where('estado_codigo', 'publicado')
                    ->first();

                if ($page === null) {
                    return null;
                }

                $sanitizer = app(HtmlSanitizer::class);

                foreach ([$locale, self::other($locale)] as $candidate) {
                    $translation = $page->translations->firstWhere('idioma_codigo', $candidate);

                    if ($translation === null) {
                        continue;
                    }

                    $body = $sanitizer->sanitize($translation->body);

                    if (trim($body) === '') {
                        continue;
                    }

                    return [
                        'title' => filled($translation->title) ? (string) $translation->title : null,
                        'body' => $body,
                        'description' => $this->excerpt($body),
                        'updated_at' => $page->updated_at?->toIso8601String(),
                        'locale' => (string) $translation->idioma_codigo,
                    ];
                }

                return null;
            }
        );
    }

    /**
     * Called from the model events so any save (panel or script) clears the cache.
     */
    public static function forget(string $slug): void
    {
        foreach (['es', 'en'] as $locale) {
            Cache::forget(self::key($slug, $locale));
        }
    }

    private function excerpt(string $body): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($body)) ?? '');

        return $text === '' ? null : Str::limit($text, 155);
    }

    private static function normalizeLocale(?string $locale): string
    {
        $locale = $locale ?? app()->getLocale();

        return in_array($locale, ['es', 'en'], true) ? $locale : 'es';
    }

    private static function other(string $locale): string
    {
        return $locale === 'es' ? 'en' : 'es';
    }

    private static function key(string $slug, string $locale): string
    {
        return "site:page:{$slug}:{$locale}";
    }
}

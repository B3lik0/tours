<?php

namespace App\Services;

use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Models\TourMedia;
use App\Models\TourWarning;
use Illuminate\Support\Collection;

/**
 * Reads localized tour content with per-field fallback to the other language.
 */
final class TourContent
{
    /**
     * @return array<string, string|null>
     */
    public static function for(Tour $tour, ?string $locale = null): array
    {
        $fields = [
            'name',
            'summary',
            'description',
            'includes',
            'excludes',
            'location',
            'meeting_point',
            'arrival_instructions',
        ];

        $content = [];

        foreach ($fields as $field) {
            $content[$field] = self::field($tour, $field, $locale);
        }

        return $content;
    }

    public static function field(Tour $tour, string $field, ?string $locale = null): ?string
    {
        $locale = self::normalizeLocale($locale);
        $translations = $tour->relationLoaded('translations')
            ? $tour->translations
            : $tour->translations()->get();

        $value = self::exact($translations, $locale)?->{$field};

        if ($value === null || $value === '') {
            $value = self::exact($translations, self::other($locale))?->{$field};
        }

        return $value === null || $value === '' ? null : (string) $value;
    }

    public static function categoryName(ParticipantCategory $category, ?string $locale = null): string
    {
        $locale = self::normalizeLocale($locale);
        $translations = $category->relationLoaded('translations')
            ? $category->translations
            : $category->translations()->get();

        $name = self::exact($translations, $locale)?->name
            ?? self::exact($translations, self::other($locale))?->name;

        return $name === null || $name === '' ? '' : (string) $name;
    }

    public static function mediaAlt(TourMedia $media, ?string $locale = null, string $fallback = ''): string
    {
        $locale = self::normalizeLocale($locale);
        $translations = $media->relationLoaded('translations')
            ? $media->translations
            : $media->translations()->get();

        $alt = self::exact($translations, $locale)?->alt
            ?? self::exact($translations, self::other($locale))?->alt;

        return $alt === null || $alt === '' ? $fallback : (string) $alt;
    }

    public static function warningText(TourWarning $warning, ?string $locale = null): ?string
    {
        $locale = self::normalizeLocale($locale);
        $translations = $warning->relationLoaded('translations')
            ? $warning->translations
            : $warning->translations()->get();

        $text = self::exact($translations, $locale)?->text
            ?? self::exact($translations, self::other($locale))?->text;

        return $text === null || $text === '' ? null : (string) $text;
    }

    private static function exact(Collection $translations, string $locale): ?object
    {
        return $translations->firstWhere('idioma_codigo', $locale);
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
}

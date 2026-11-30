<?php

namespace App\Services\Seo;

use App\Models\CategoryPrice;
use App\Models\Departure;
use App\Models\Tour;
use App\Services\Availability;
use App\Services\PriceResolver;

final class StructuredData
{
    /**
     * @param  array<string, string|null>  $content
     * @return array<string, mixed>
     */
    public static function tour(Tour $tour, array $content, string $locale, string $currency, ?int $fromPrice): array
    {
        $url = route('tour', ['locale' => $locale, 'slug' => $tour->slug]);

        $images = $tour->media
            ->sortBy('position')
            ->map(fn ($media) => SeoMeta::absoluteUrl($media->url))
            ->filter()
            ->values()
            ->all();

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $content['name'] ?? $tour->slug,
            'description' => $content['description'] ?? $content['summary'],
            'url' => $url,
            'inLanguage' => $locale,
        ];

        if ($images !== []) {
            $data['image'] = $images;
        }

        if ($fromPrice !== null) {
            $data['offers'] = [
                '@type' => 'Offer',
                'url' => $url,
                'priceCurrency' => strtoupper($currency),
                'price' => self::price($fromPrice),
                'availability' => self::hasBookableDeparture($tour)
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/SoldOut',
            ];
        } elseif (($fallbackPrice = self::fallbackPrice($tour, $currency)) !== null) {
            // No future departures: quote the reference category and mark it sold out.
            $data['offers'] = [
                '@type' => 'Offer',
                'url' => $url,
                'priceCurrency' => strtoupper($currency),
                'price' => self::price($fallbackPrice),
                'availability' => 'https://schema.org/SoldOut',
            ];
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public static function home(string $locale): array
    {
        $name = (string) config('app.name');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    'name' => $name,
                    'url' => url('/'.$locale),
                    'inLanguage' => $locale,
                ],
                [
                    '@type' => 'Organization',
                    'name' => $name,
                    'url' => url('/'),
                ],
            ],
        ];
    }

    /**
     * Minor units to the decimal string schema.org expects (both supported
     * currencies use two decimals).
     */
    public static function price(int $minorUnits): string
    {
        return sprintf('%d.%02d', intdiv($minorUnits, 100), $minorUnits % 100);
    }

    private static function hasBookableDeparture(Tour $tour): bool
    {
        return $tour->departures()
            ->where('estado_codigo', 'abierta')
            ->where('starts_at', '>', now())
            ->get()
            ->contains(fn (Departure $departure) => Availability::remaining($departure) > 0);
    }

    private static function fallbackPrice(Tour $tour, string $currency): ?int
    {
        $category = $tour->categories()
            ->where('active', true)
            ->where('is_reference_from', true)
            ->orderBy('position')
            ->first();

        if ($category === null) {
            return null;
        }

        $base = CategoryPrice::query()
            ->where('participant_category_id', $category->id)
            ->where('moneda_codigo', strtoupper($currency))
            ->value('base_price');

        return $base === null ? null : PriceResolver::publicPrice((int) $base, $currency);
    }
}

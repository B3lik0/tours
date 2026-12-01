<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Services\Currency;
use App\Services\Format;
use App\Services\Seo\StructuredData;
use App\Services\TourCatalog;
use App\Services\TourContent;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $locale = app()->getLocale();
        $currency = Currency::current();

        $tours = Tour::query()
            ->where('estado_codigo', 'publicado')
            ->with(['translations', 'media.translations'])
            ->get()
            ->sort(fn (Tour $a, Tour $b) => $this->compare($a, $b, $locale))
            ->values()
            ->map(function (Tour $tour) use ($locale, $currency) {
                $name = TourContent::field($tour, 'name', $locale) ?? $tour->slug;
                $media = $tour->media->sortBy('position')->first();
                $fromPrice = TourCatalog::startingPrice($tour, $currency);

                return [
                    'slug' => $tour->slug,
                    'name' => $name,
                    'summary' => TourContent::field($tour, 'summary', $locale),
                    'image' => $media?->url,
                    'image_alt' => $media
                        ? TourContent::mediaAlt($media, $locale, $name)
                        : $name,
                    'duration' => Format::duration($tour->duration_minutes),
                    'from_price' => $fromPrice,
                    'is_featured' => $tour->is_featured,
                ];
            })
            ->all();

        return view('home', [
            'tours' => $tours,
            'locale' => $locale,
            'currency' => $currency,
            'jsonLd' => StructuredData::home($locale),
        ]);
    }

    private function compare(Tour $a, Tour $b, string $locale): int
    {
        if ($a->is_featured !== $b->is_featured) {
            return $a->is_featured ? -1 : 1;
        }

        if ($a->is_featured) {
            $order = ($a->featured_order ?? PHP_INT_MAX) <=> ($b->featured_order ?? PHP_INT_MAX);

            if ($order !== 0) {
                return $order;
            }
        }

        return strcmp(
            mb_strtolower(TourContent::field($a, 'name', $locale) ?? $a->slug),
            mb_strtolower(TourContent::field($b, 'name', $locale) ?? $b->slug)
        );
    }
}

<?php

namespace App\Services\Admin;

use App\Models\Tour;
use App\Services\Currency;
use App\Services\TourCatalog;
use App\Services\TourContent;
use Illuminate\Http\Response;

/**
 * Renders the public tour view for drafts. Access is restricted by the route.
 */
final class TourPreview
{
    public function render(Tour $tour, string $locale): Response
    {
        $tour->load([
            'translations',
            'media.translations',
            'categories' => fn ($query) => $query->where('active', true)->orderBy('position')->with('translations'),
            'idiomas',
            'warnings' => fn ($query) => $query->orderBy('position')->with('translations'),
        ]);

        $currency = Currency::current();

        return response()
            ->view('tour', [
                'tour' => $tour,
                'content' => TourContent::for($tour, $locale),
                'locale' => $locale,
                'currency' => $currency,
                'fromPrice' => TourCatalog::startingPrice($tour, $currency),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}

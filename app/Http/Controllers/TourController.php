<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Services\Analytics\Analytics;
use App\Services\Currency;
use App\Services\Seo\StructuredData;
use App\Services\TourCatalog;
use App\Services\TourContent;
use Illuminate\Contracts\View\View;

class TourController extends Controller
{
    public function show(string $locale, string $slug): View
    {
        $tour = Tour::query()
            ->where('slug', $slug)
            ->where('estado_codigo', 'publicado')
            ->with([
                'translations',
                'media.translations',
                'categories' => fn ($query) => $query->where('active', true)->orderBy('position')->with('translations'),
                'idiomas',
                'warnings' => fn ($query) => $query->orderBy('position')->with('translations'),
            ])
            ->firstOrFail();

        $content = TourContent::for($tour, $locale);
        $currency = Currency::current();
        $fromPrice = TourCatalog::startingPrice($tour, $currency);

        app(Analytics::class)->record(Analytics::TOUR_VIEW, [
            'tour_id' => $tour->id,
            'locale' => $locale,
            'moneda_codigo' => $currency,
        ]);

        return view('tour', [
            'tour' => $tour,
            'content' => $content,
            'locale' => $locale,
            'currency' => $currency,
            'fromPrice' => $fromPrice,
            'jsonLd' => StructuredData::tour($tour, $content, $locale, $currency, $fromPrice),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\Seo\Sitemap;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /livewire',
            'Disallow: /stripe',
        ];

        foreach (['es', 'en'] as $locale) {
            foreach (['cart', 'checkout', 'account', 'booking'] as $privatePath) {
                $lines[] = "Disallow: /{$locale}/{$privatePath}";
            }
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function sitemap(Sitemap $sitemap): Response
    {
        // The sitemap is cached for an hour; tour changes reach it at the next rebuild.
        $xml = Cache::store('database')->remember(
            Sitemap::CACHE_KEY,
            now()->addMinutes(Sitemap::CACHE_TTL_MINUTES),
            fn (): string => $sitemap->xml(),
        );

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}

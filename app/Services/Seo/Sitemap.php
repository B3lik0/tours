<?php

namespace App\Services\Seo;

use App\Models\Tour;
use XMLWriter;

final class Sitemap
{
    public const CACHE_KEY = 'seo:sitemap';

    public const CACHE_TTL_MINUTES = 60;

    public function xml(): string
    {
        $writer = new XMLWriter();
        $writer->openMemory();
        $writer->setIndent(true);
        $writer->startDocument('1.0', 'UTF-8');
        $writer->startElement('urlset');
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $writer->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');

        foreach ($this->entries() as $entry) {
            $writer->startElement('url');
            $writer->writeElement('loc', $entry['loc']);

            if ($entry['lastmod'] !== null) {
                $writer->writeElement('lastmod', $entry['lastmod']);
            }

            foreach ($entry['alternates'] as $hreflang => $href) {
                $writer->startElement('xhtml:link');
                $writer->writeAttribute('rel', 'alternate');
                $writer->writeAttribute('hreflang', $hreflang);
                $writer->writeAttribute('href', $href);
                $writer->endElement();
            }

            $writer->endElement();
        }

        $writer->endElement();
        $writer->endDocument();

        return $writer->outputMemory();
    }

    /**
     * Every logical page is emitted once per language, each entry carrying the
     * alternates for both languages plus x-default.
     *
     * @return list<array{loc: string, lastmod: string|null, alternates: array<string, string>}>
     */
    public function entries(): array
    {
        $entries = [];

        foreach ($this->pages() as $page) {
            $alternates = [
                'es' => $page['urls']['es'],
                'en' => $page['urls']['en'],
                'x-default' => $page['urls']['es'],
            ];

            foreach (['es', 'en'] as $locale) {
                $entries[] = [
                    'loc' => $page['urls'][$locale],
                    'lastmod' => $page['lastmod'],
                    'alternates' => $alternates,
                ];
            }
        }

        return $entries;
    }

    /**
     * @return list<array{urls: array{es: string, en: string}, lastmod: string|null}>
     */
    private function pages(): array
    {
        $pages = [
            $this->page(fn (string $locale) => route('home', ['locale' => $locale])),
        ];

        Tour::query()
            ->where('estado_codigo', 'publicado')
            ->orderBy('slug')
            ->get(['slug', 'updated_at'])
            ->each(function (Tour $tour) use (&$pages): void {
                $pages[] = [
                    'urls' => [
                        'es' => route('tour', ['locale' => 'es', 'slug' => $tour->slug]),
                        'en' => route('tour', ['locale' => 'en', 'slug' => $tour->slug]),
                    ],
                    'lastmod' => $tour->updated_at?->toAtomString(),
                ];
            });

        foreach (['terms', 'privacy', 'cookies'] as $legalPage) {
            $pages[] = $this->page(
                fn (string $locale) => route('legal', ['locale' => $locale, 'page' => $legalPage])
            );
        }

        $pages[] = $this->page(fn (string $locale) => route('contact', ['locale' => $locale]));

        return $pages;
    }

    /**
     * @param  callable(string): string  $url
     * @return array{urls: array{es: string, en: string}, lastmod: string|null}
     */
    private function page(callable $url): array
    {
        return [
            'urls' => [
                'es' => $url('es'),
                'en' => $url('en'),
            ],
            'lastmod' => null,
        ];
    }
}

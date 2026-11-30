<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * The provisional texts live in the translation files until the team
     * publishes a page; the seed only copies them into the editor.
     */
    private const PAGES = [
        'terms' => [
            'is_legal' => true,
            'title' => 'site.legal.terms.title',
            'body' => 'site.legal.terms.text',
        ],
        'privacy' => [
            'is_legal' => true,
            'title' => 'site.legal.privacy.title',
            'body' => 'site.legal.privacy.text',
        ],
        'cancellation-refund' => [
            'is_legal' => true,
            'title' => 'site.legal.cancellation-refund.title',
            'body' => 'site.legal.cancellation-refund.text',
        ],
        'cookies' => [
            'is_legal' => true,
            'title' => 'site.legal.cookies.title',
            'body' => 'site.legal.cookies.text',
        ],
        'contact' => [
            'is_legal' => false,
            'title' => 'site.contact.title',
            'body' => 'site.contact.intro',
        ],
        'home-hero' => [
            'is_legal' => false,
            'title' => 'site.home.title',
            'body' => 'site.home.subtitle',
        ],
    ];

    public function run(): void
    {
        foreach (self::PAGES as $slug => $definition) {
            $page = Page::query()->updateOrCreate(
                ['slug' => $slug],
                ['estado_codigo' => 'borrador', 'is_legal' => $definition['is_legal']],
            );

            foreach (['es', 'en'] as $locale) {
                $page->translations()->updateOrCreate(
                    ['idioma_codigo' => $locale],
                    [
                        'title' => __($definition['title'], [], $locale),
                        'body' => __($definition['body'], [], $locale),
                    ],
                );
            }
        }
    }
}

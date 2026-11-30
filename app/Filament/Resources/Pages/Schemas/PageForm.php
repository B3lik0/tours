<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Models\Page;
use App\Services\Content\HtmlSanitizer;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('page')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('admin.cms.translations_es'))
                            ->schema(self::translationFields('es', true)),
                        Tab::make(__('admin.cms.translations_en'))
                            ->schema(self::translationFields('en', false)),
                        Tab::make(__('admin.cms.state'))
                            ->schema([
                                TextInput::make('slug')
                                    ->label(__('admin.cms.fields.slug'))
                                    ->disabled()
                                    ->dehydrated(false),
                                Select::make('estado_codigo')
                                    ->label(__('admin.cms.state'))
                                    ->options([
                                        'borrador' => __('admin.status.borrador'),
                                        'publicado' => __('admin.status.publicado'),
                                    ])
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    /**
     * @return array<int, mixed>
     */
    private static function translationFields(string $locale, bool $isPrimary): array
    {
        return [
            TextInput::make("translations.{$locale}.title")
                ->label(__('admin.cms.fields.title'))
                ->required($isPrimary)
                ->maxLength(255),
            RichEditor::make("translations.{$locale}.body")
                ->label(__('admin.cms.fields.body'))
                ->toolbarButtons([
                    ['bold', 'italic', 'underline', 'link'],
                    ['h2', 'h3', 'h4'],
                    ['blockquote', 'bulletList', 'orderedList'],
                    ['undo', 'redo'],
                ])
                ->columnSpanFull(),
        ];
    }

    /**
     * Every stored body passes through the allow-list, whatever the form sent.
     *
     * @param  array<string, mixed>  $translations
     */
    public static function persistTranslations(Page $page, array $translations): void
    {
        $sanitizer = app(HtmlSanitizer::class);

        foreach (['es', 'en'] as $locale) {
            $values = $translations[$locale] ?? [];
            $title = trim((string) ($values['title'] ?? ''));
            $rawBody = $values['body'] ?? null;
            $body = is_string($rawBody) && trim($rawBody) !== ''
                ? $sanitizer->sanitize($rawBody)
                : null;

            if ($title === '' && $body === null) {
                $page->translations()
                    ->where('idioma_codigo', $locale)
                    ->first()
                    ?->delete();

                continue;
            }

            $page->translations()->updateOrCreate(
                ['idioma_codigo' => $locale],
                ['title' => $title === '' ? $page->slug : $title, 'body' => $body],
            );
        }
    }
}

<?php

namespace App\Filament\Resources\Tours\Schemas;

use App\Models\Tour;
use DateTimeZone;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TourForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('tour')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('admin.tour.translations_es'))
                            ->schema(self::translationFields('es', true)),
                        Tab::make(__('admin.tour.translations_en'))
                            ->schema(self::translationFields('en', false)),
                        Tab::make(__('admin.tour.schedule'))
                            ->schema([
                                TextInput::make('slug')
                                    ->label(__('admin.fields.slug'))
                                    ->required()
                                    ->maxLength(200)
                                    ->unique(ignoreRecord: true)
                                    ->alphaDash(),
                                Select::make('estado_codigo')
                                    ->label(__('admin.fields.status'))
                                    ->options(self::statusOptions())
                                    ->required(),
                                Select::make('timezone')
                                    ->label(__('admin.fields.timezone'))
                                    ->options(fn (): array => collect(DateTimeZone::listIdentifiers())
                                        ->mapWithKeys(fn (string $timezone): array => [$timezone => $timezone])
                                        ->all())
                                    ->searchable()
                                    ->required(),
                                TextInput::make('duration_minutes')
                                    ->label(__('admin.fields.duration_minutes'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->required(),
                                TextInput::make('booking_cutoff_hours')
                                    ->label(__('admin.fields.booking_cutoff_hours'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->required(),
                                TextInput::make('cancellation_hours')
                                    ->label(__('admin.fields.cancellation_hours'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->required(),
                                TextInput::make('min_people')
                                    ->label(__('admin.fields.min_people'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->required(),
                                TextInput::make('max_people')
                                    ->label(__('admin.fields.max_people'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->required(),
                                Toggle::make('requires_adult')
                                    ->label(__('admin.fields.requires_adult')),
                                Select::make('idiomas')
                                    ->label(__('admin.fields.languages'))
                                    ->relationship('idiomas', 'nombre')
                                    ->multiple()
                                    ->preload(),
                            ]),
                        Tab::make(__('admin.tour.featured'))
                            ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                            ->schema([
                                Toggle::make('is_featured')
                                    ->label(__('admin.fields.is_featured')),
                                TextInput::make('featured_order')
                                    ->label(__('admin.fields.featured_order'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0),
                            ]),
                    ]),
            ]);
    }

    /**
     * @return array<int, Section>
     */
    private static function translationFields(string $locale, bool $isPrimary): array
    {
        $suffix = ".{$locale}";

        return [
            Section::make()
                ->columns(2)
                ->schema([
                    TextInput::make("translations{$suffix}.name")
                        ->label(__('admin.fields.name'))
                        ->required($isPrimary)
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Textarea::make("translations{$suffix}.summary")
                        ->label(__('admin.fields.summary'))
                        ->rows(2)
                        ->maxLength(500)
                        ->columnSpanFull(),
                    Textarea::make("translations{$suffix}.description")
                        ->label(__('admin.fields.description'))
                        ->rows(5)
                        ->columnSpanFull(),
                    Textarea::make("translations{$suffix}.includes")
                        ->label(__('admin.fields.includes'))
                        ->rows(3),
                    Textarea::make("translations{$suffix}.excludes")
                        ->label(__('admin.fields.excludes'))
                        ->rows(3),
                    TextInput::make("translations{$suffix}.location")
                        ->label(__('admin.fields.location'))
                        ->maxLength(200),
                    Textarea::make("translations{$suffix}.meeting_point")
                        ->label(__('admin.fields.meeting_point'))
                        ->rows(2),
                    Textarea::make("translations{$suffix}.arrival_instructions")
                        ->label(__('admin.fields.arrival_instructions'))
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return collect(['borrador', 'publicado', 'archivado'])
            ->mapWithKeys(fn (string $status): array => [$status => __('admin.status.'.$status)])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $translations
     */
    public static function persistTranslations(Tour $tour, array $translations): void
    {
        foreach (['es', 'en'] as $locale) {
            $values = array_map(
                fn ($value) => $value === '' ? null : $value,
                $translations[$locale] ?? [],
            );

            $translation = $tour->translations()
                ->where('idioma_codigo', $locale)
                ->first();

            if (blank($values['name'] ?? null)) {
                unset($values['name']);
            }

            if ($translation !== null) {
                if ($values !== []) {
                    $translation->update($values);
                }

                continue;
            }

            if (blank($values['name'] ?? null)) {
                continue;
            }

            $tour->translations()->create([
                'idioma_codigo' => $locale,
                ...$values,
            ]);
        }
    }

    public static function slugFromName(string $name): string
    {
        return Str::slug($name);
    }
}

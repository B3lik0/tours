<?php

namespace App\Filament\Resources\Tours\RelationManagers;

use App\Models\TourMedia;
use App\Services\Admin\AuditLogger;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class MediaRelationManager extends RelationManager
{
    protected static string $relationship = 'media';

    /** @var array<int, string> */
    private const TRANSLATION_FIELDS = ['alt_es', 'alt_en'];

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.media.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('url')
                    ->label(__('admin.fields.image'))
                    ->image()
                    ->rules(['image'])
                    ->disk('public')
                    ->directory('tours')
                    ->visibility('public')
                    ->maxSize(5120)
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('position')
                    ->label(__('admin.fields.position'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required()
                    ->rule(fn (?TourMedia $record) => Rule::unique('tour_media', 'position')
                        ->where(fn ($query) => $query->where('tour_id', $this->getOwnerRecord()->id))
                        ->ignore($record?->getKey())),
                TextInput::make('alt_es')
                    ->label(__('admin.fields.alt_es'))
                    ->maxLength(255),
                TextInput::make('alt_en')
                    ->label(__('admin.fields.alt_en'))
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('url')
            ->modelLabel(__('admin.media.title'))
            ->pluralModelLabel(__('admin.media.title'))
            ->defaultSort('position')
            ->columns([
                ImageColumn::make('url')
                    ->label(__('admin.fields.image'))
                    ->height(48)
                    ->width(64),
                TextColumn::make('position')
                    ->label(__('admin.fields.position'))
                    ->sortable(),
                TextColumn::make('translations.alt')
                    ->label(__('admin.fields.alt_es'))
                    ->listWithLineBreaks()
                    ->limit(60),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(function (array $data): array {
                        $data['position'] ??= ((int) $this->getOwnerRecord()->media()->max('position')) + 1;

                        return $data;
                    })
                    ->after(function (TourMedia $record, array $data): void {
                        $this->saveTranslations($record, $data);

                        app(AuditLogger::class)->log(
                            'media.created',
                            'tour_media',
                            $record->id,
                            null,
                            ['position' => $record->position, 'url' => $record->getRawOriginal('url')],
                        );
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->fillForm(fn (TourMedia $record): array => [
                        ...$record->attributesToArray(),
                        'url' => $record->getRawOriginal('url'),
                        'alt_es' => $record->translation('es')?->alt,
                        'alt_en' => $record->translation('en')?->alt,
                    ])
                    ->after(function (TourMedia $record, array $data): void {
                        $this->saveTranslations($record, $data);

                        app(AuditLogger::class)->log(
                            'media.updated',
                            'tour_media',
                            $record->id,
                            null,
                            ['position' => $record->position, 'url' => $record->getRawOriginal('url')],
                        );
                    }),
                DeleteAction::make()
                    ->after(function (TourMedia $record): void {
                        app(AuditLogger::class)->log(
                            'media.deleted',
                            'tour_media',
                            $record->id,
                            ['url' => $record->getRawOriginal('url'), 'position' => $record->position],
                            null,
                        );
                    }),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveTranslations(TourMedia $media, array $data): void
    {
        foreach (['es' => 'alt_es', 'en' => 'alt_en'] as $locale => $field) {
            $alt = $data[$field] ?? null;

            if ($alt === null || $alt === '') {
                continue;
            }

            $media->translations()->updateOrCreate(
                ['idioma_codigo' => $locale],
                ['alt' => $alt],
            );
        }
    }
}

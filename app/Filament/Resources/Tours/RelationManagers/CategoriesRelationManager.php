<?php

namespace App\Filament\Resources\Tours\RelationManagers;

use App\Models\ParticipantCategory;
use App\Services\Admin\AuditLogger;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class CategoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'categories';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.categories.title');
    }

    /**
     * PRC-1 default traveler categories.
     *
     * @var array<int, array<string, mixed>>
     */
    private const DEFAULTS = [
        ['position' => 0, 'age_from' => 12, 'age_to' => null, 'is_national' => false, 'is_reference_from' => true, 'es' => 'Adulto (12+)', 'en' => 'Adult (12+)'],
        ['position' => 1, 'age_from' => 3, 'age_to' => 11, 'is_national' => false, 'is_reference_from' => false, 'es' => 'Niño (3-11)', 'en' => 'Child (3-11)'],
        ['position' => 2, 'age_from' => 0, 'age_to' => 2, 'is_national' => false, 'is_reference_from' => false, 'es' => 'Infante (0-2)', 'en' => 'Infant (0-2)'],
        ['position' => 3, 'age_from' => 12, 'age_to' => null, 'is_national' => true, 'is_reference_from' => false, 'es' => 'Adulto nacional (12+)', 'en' => 'National adult (12+)'],
        ['position' => 4, 'age_from' => 3, 'age_to' => 11, 'is_national' => true, 'is_reference_from' => false, 'es' => 'Niño nacional (3-11)', 'en' => 'National child (3-11)'],
    ];

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name_es')
                    ->label(__('admin.fields.name').' (ES)')
                    ->required()
                    ->maxLength(100),
                TextInput::make('name_en')
                    ->label(__('admin.fields.name').' (EN)')
                    ->maxLength(100),
                TextInput::make('age_from')
                    ->label(__('admin.fields.age_from'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(120)
                    ->required(),
                TextInput::make('age_to')
                    ->label(__('admin.fields.age_to'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(120)
                    ->gte('age_from'),
                Toggle::make('is_national')
                    ->label(__('admin.fields.is_national')),
                Toggle::make('occupies_capacity')
                    ->label(__('admin.fields.occupies_capacity'))
                    ->default(true),
                Toggle::make('is_reference_from')
                    ->label(__('admin.fields.is_reference_from')),
                Toggle::make('active')
                    ->label(__('admin.fields.active'))
                    ->default(true),
                TextInput::make('position')
                    ->label(__('admin.fields.position'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required()
                    ->rule(fn (?ParticipantCategory $record) => Rule::unique('participant_category', 'position')
                        ->where(fn ($query) => $query->where('tour_id', $this->getOwnerRecord()->id))
                        ->ignore($record?->getKey())),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modelLabel(__('admin.categories.title'))
            ->pluralModelLabel(__('admin.categories.title'))
            ->defaultSort('position')
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->getStateUsing(fn (ParticipantCategory $record): string => $record->translation('es')?->name ?? '')
                    ->description(fn (ParticipantCategory $record): ?string => $record->translation('en')?->name),
                TextColumn::make('age_from')
                    ->label(__('admin.fields.age_from'))
                    ->formatStateUsing(fn (int $state, ParticipantCategory $record): string => $record->age_to === null
                        ? $state.'+'
                        : $state.'-'.$record->age_to),
                IconColumn::make('is_national')
                    ->label(__('admin.fields.is_national'))
                    ->boolean(),
                IconColumn::make('occupies_capacity')
                    ->label(__('admin.fields.occupies_capacity'))
                    ->boolean(),
                IconColumn::make('is_reference_from')
                    ->label(__('admin.fields.is_reference_from'))
                    ->boolean(),
                TextColumn::make('position')
                    ->label(__('admin.fields.position'))
                    ->sortable(),
                IconColumn::make('active')
                    ->label(__('admin.fields.active'))
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(function (array $data): array {
                        $data['position'] ??= ((int) $this->getOwnerRecord()->categories()->max('position')) + 1;

                        return $data;
                    })
                    ->after(function (ParticipantCategory $record, array $data): void {
                        $this->saveTranslations($record, $data);

                        app(AuditLogger::class)->log(
                            'category.created',
                            'participant_category',
                            $record->id,
                            null,
                            ['name_es' => $data['name_es'] ?? null, 'position' => $record->position],
                        );
                    }),
                Action::make('defaultCategories')
                    ->label(__('admin.categories.defaults'))
                    ->icon('heroicon-o-sparkles')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => ! $this->getOwnerRecord()->categories()->exists())
                    ->action(function (): void {
                        if ($this->getOwnerRecord()->categories()->exists()) {
                            Notification::make()->warning()->title(__('admin.categories.defaults_exist'))->send();

                            return;
                        }

                        foreach (self::DEFAULTS as $definition) {
                            $category = ParticipantCategory::create([
                                'tour_id' => $this->getOwnerRecord()->id,
                                'position' => $definition['position'],
                                'age_from' => $definition['age_from'],
                                'age_to' => $definition['age_to'],
                                'is_national' => $definition['is_national'],
                                'occupies_capacity' => true,
                                'is_reference_from' => $definition['is_reference_from'],
                                'active' => true,
                            ]);

                            foreach (['es', 'en'] as $locale) {
                                $category->translations()->create([
                                    'idioma_codigo' => $locale,
                                    'name' => $definition[$locale],
                                ]);
                            }
                        }

                        app(AuditLogger::class)->log(
                            'category.defaults.created',
                            'tour',
                            $this->getOwnerRecord()->id,
                            null,
                            ['categories' => count(self::DEFAULTS)],
                        );

                        Notification::make()->success()->title(__('admin.categories.defaults_added'))->send();
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->fillForm(fn (ParticipantCategory $record): array => [
                        ...$record->attributesToArray(),
                        'name_es' => $record->translation('es')?->name,
                        'name_en' => $record->translation('en')?->name,
                    ])
                    ->after(function (ParticipantCategory $record, array $data): void {
                        $this->saveTranslations($record, $data);

                        app(AuditLogger::class)->log(
                            'category.updated',
                            'participant_category',
                            $record->id,
                            null,
                            ['name_es' => $data['name_es'] ?? null, 'position' => $record->position],
                        );
                    }),
                DeleteAction::make()
                    ->after(function (ParticipantCategory $record): void {
                        app(AuditLogger::class)->log(
                            'category.deleted',
                            'participant_category',
                            $record->id,
                            ['name_es' => $record->translation('es')?->name, 'position' => $record->position],
                            null,
                        );
                    }),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveTranslations(ParticipantCategory $category, array $data): void
    {
        foreach (['es' => 'name_es', 'en' => 'name_en'] as $locale => $field) {
            $name = $data[$field] ?? null;

            if ($name === null || $name === '') {
                continue;
            }

            $category->translations()->updateOrCreate(
                ['idioma_codigo' => $locale],
                ['name' => $name],
            );
        }
    }
}

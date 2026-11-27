<?php

namespace App\Filament\Resources\Tours\RelationManagers;

use App\Models\TipoAdvertencia;
use App\Models\TourWarning;
use App\Services\Admin\AuditLogger;
use App\Services\Currency;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class WarningsRelationManager extends RelationManager
{
    protected static string $relationship = 'warnings';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.warnings.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tipo_advertencia_codigo')
                    ->label(__('admin.fields.type'))
                    ->options(fn (): array => TipoAdvertencia::query()
                        ->where('activo', true)
                        ->orderBy('codigo')
                        ->pluck('nombre', 'codigo')
                        ->all())
                    ->required(),
                Textarea::make('text_es')
                    ->label(__('admin.fields.text_es'))
                    ->rows(2)
                    ->required(),
                Textarea::make('text_en')
                    ->label(__('admin.fields.text_en'))
                    ->rows(2),
                TextInput::make('amount')
                    ->label(__('admin.fields.amount'))
                    ->numeric()
                    ->minValue(0)
                    ->step(0.01),
                Select::make('moneda_codigo')
                    ->label(__('admin.fields.currency'))
                    ->options(['MXN' => 'MXN', 'USD' => 'USD']),
                Toggle::make('requires_acceptance')
                    ->label(__('admin.fields.requires_acceptance')),
                TextInput::make('position')
                    ->label(__('admin.fields.position'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required()
                    ->rule(fn (?TourWarning $record) => Rule::unique('tour_warning', 'position')
                        ->where(fn ($query) => $query->where('tour_id', $this->getOwnerRecord()->id))
                        ->ignore($record?->getKey())),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modelLabel(__('admin.warnings.title'))
            ->pluralModelLabel(__('admin.warnings.title'))
            ->defaultSort('position')
            ->columns([
                TextColumn::make('tipo.nombre')
                    ->label(__('admin.fields.type')),
                TextColumn::make('text')
                    ->label(__('admin.fields.text_es'))
                    ->getStateUsing(fn (TourWarning $record): ?string => $record->translation('es')?->text)
                    ->wrap(),
                TextColumn::make('amount')
                    ->label(__('admin.fields.amount'))
                    ->formatStateUsing(fn (?int $state, TourWarning $record): string => $state === null
                        ? '—'
                        : Currency::format($state, $record->moneda_codigo ?? 'MXN')),
                IconColumn::make('requires_acceptance')
                    ->label(__('admin.fields.requires_acceptance'))
                    ->boolean(),
                TextColumn::make('position')
                    ->label(__('admin.fields.position'))
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(function (array $data): array {
                        $data['position'] ??= ((int) $this->getOwnerRecord()->warnings()->max('position')) + 1;
                        $data['amount'] = filled($data['amount'] ?? null) ? (int) round(((float) $data['amount']) * 100) : null;

                        return $data;
                    })
                    ->after(function (TourWarning $record, array $data): void {
                        $this->saveTranslations($record, $data);
                        $this->audit('warning.created', $record, $data);
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->fillForm(fn (TourWarning $record): array => [
                        ...$record->attributesToArray(),
                        'amount' => $record->amount === null ? null : $record->amount / 100,
                        'text_es' => $record->translation('es')?->text,
                        'text_en' => $record->translation('en')?->text,
                    ])
                    ->mutateDataUsing(function (array $data): array {
                        $data['amount'] = filled($data['amount'] ?? null) ? (int) round(((float) $data['amount']) * 100) : null;

                        return $data;
                    })
                    ->after(function (TourWarning $record, array $data): void {
                        $this->saveTranslations($record, $data);
                        $this->audit('warning.updated', $record, $data);
                    }),
                DeleteAction::make()
                    ->after(function (TourWarning $record): void {
                        app(AuditLogger::class)->log(
                            'warning.deleted',
                            'tour_warning',
                            $record->id,
                            ['text_es' => $record->translation('es')?->text, 'position' => $record->position],
                            null,
                        );
                    }),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveTranslations(TourWarning $warning, array $data): void
    {
        foreach (['es' => 'text_es', 'en' => 'text_en'] as $locale => $field) {
            $text = $data[$field] ?? null;

            if ($text === null || $text === '') {
                continue;
            }

            $warning->translations()->updateOrCreate(
                ['idioma_codigo' => $locale],
                ['text' => $text],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function audit(string $action, TourWarning $warning, array $data): void
    {
        app(AuditLogger::class)->log(
            $action,
            'tour_warning',
            $warning->id,
            null,
            [
                'text_es' => $data['text_es'] ?? null,
                'amount' => $warning->amount,
                'moneda_codigo' => $warning->moneda_codigo,
                'requires_acceptance' => $warning->requires_acceptance,
                'position' => $warning->position,
            ],
        );
    }
}

<?php

namespace App\Filament\Resources\PriceHistories;

use App\Models\PriceHistory;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PriceHistoryResource extends Resource
{
    protected static ?string $model = PriceHistory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 41;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('changed_at', 'desc')
            ->columns([
                TextColumn::make('changed_at')
                    ->label(__('admin.fields.changed_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('entity_type')
                    ->label(__('admin.fields.entity'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'fee_amortization' => __('admin.price_history.fee'),
                        'departure_price' => __('admin.price_history.departure_price'),
                        default => __('admin.price_history.category_price'),
                    }),
                TextColumn::make('entity_id')
                    ->label(__('admin.fields.entity_id')),
                TextColumn::make('moneda_codigo')
                    ->label(__('admin.fields.currency')),
                TextColumn::make('old_value')
                    ->label(__('admin.fields.old_value'))
                    ->formatStateUsing(fn ($state, PriceHistory $record): string => $record->entity_type === 'fee_amortization'
                        ? ($state === null ? '—' : $state.' bp')
                        : ($state === null ? '—' : number_format($state / 100, 2).' '.$record->moneda_codigo)),
                TextColumn::make('new_value')
                    ->label(__('admin.fields.new_value'))
                    ->formatStateUsing(fn ($state, PriceHistory $record): string => $record->entity_type === 'fee_amortization'
                        ? ($state === null ? '—' : $state.' bp')
                        : ($state === null ? '—' : number_format($state / 100, 2).' '.$record->moneda_codigo)),
                TextColumn::make('changedBy.name')
                    ->label(__('admin.fields.changed_by'))
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('entity_type')
                    ->label(__('admin.fields.entity'))
                    ->options([
                        'category_price' => __('admin.price_history.category_price'),
                        'departure_price' => __('admin.price_history.departure_price'),
                        'fee_amortization' => __('admin.price_history.fee'),
                    ]),
                SelectFilter::make('moneda_codigo')
                    ->label(__('admin.fields.currency'))
                    ->options(['MXN' => 'MXN', 'USD' => 'USD']),
                Filter::make('changed_at')
                    ->label(__('admin.fields.changed_at'))
                    ->form([
                        DatePicker::make('from')->label(__('admin.departures.from')),
                        DatePicker::make('until')->label(__('admin.departures.to')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('changed_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate('changed_at', '<=', $date));
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPriceHistories::route('/'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('admin.price_history.title');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.price_history.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.price_history');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.audit');
    }
}

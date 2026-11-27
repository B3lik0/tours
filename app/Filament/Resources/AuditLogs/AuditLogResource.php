<?php

namespace App\Filament\Resources\AuditLogs;

use App\Models\AuditLog;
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

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 40;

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
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('admin.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('actor.name')
                    ->label(__('admin.fields.actor'))
                    ->placeholder('—'),
                TextColumn::make('action')
                    ->label(__('admin.fields.action'))
                    ->badge()
                    ->searchable(),
                TextColumn::make('entity_type')
                    ->label(__('admin.fields.entity'))
                    ->formatStateUsing(fn (string $state): string => class_basename($state)),
                TextColumn::make('entity_id')
                    ->label(__('admin.fields.entity_id')),
                TextColumn::make('before_snapshot')
                    ->label(__('admin.fields.before'))
                    ->limit(60)
                    ->toggleable(),
                TextColumn::make('after_snapshot')
                    ->label(__('admin.fields.after'))
                    ->limit(60)
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('actor_id')
                    ->label(__('admin.fields.actor'))
                    ->relationship('actor', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('entity_type')
                    ->label(__('admin.fields.entity'))
                    ->options(fn (): array => AuditLog::query()
                        ->distinct()
                        ->orderBy('entity_type')
                        ->pluck('entity_type', 'entity_type')
                        ->mapWithKeys(fn (string $type): array => [$type => class_basename($type)])
                        ->all()),
                Filter::make('created_at')
                    ->label(__('admin.fields.created_at'))
                    ->form([
                        DatePicker::make('from')->label(__('admin.departures.from')),
                        DatePicker::make('until')->label(__('admin.departures.to')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date));
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditLogs::route('/'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('admin.audit.title');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.audit.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.audit_log');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.audit');
    }
}

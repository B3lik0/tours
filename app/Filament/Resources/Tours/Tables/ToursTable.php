<?php

namespace App\Filament\Resources\Tours\Tables;

use App\Filament\Resources\Tours\Schemas\TourForm;
use App\Models\Tour;
use App\Services\Format;
use App\Services\TourContent;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ToursTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                ImageColumn::make('cover')
                    ->label('')
                    ->getStateUsing(fn (Tour $record): ?string => $record->media()->orderBy('position')->first()?->url)
                    ->height(40)
                    ->width(56),
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->getStateUsing(fn (Tour $record): string => TourContent::field($record, 'name', app()->getLocale()) ?? $record->slug)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $query) use ($search): void {
                            $query
                                ->where('slug', 'like', "%{$search}%")
                                ->orWhereHas('translations', fn (Builder $translations) => $translations->where('name', 'like', "%{$search}%"));
                        });
                    })
                    ->wrap(),
                TextColumn::make('slug')
                    ->label(__('admin.fields.slug'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('estado_codigo')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('admin.status.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'publicado' => 'success',
                        'archivado' => 'gray',
                        default => 'warning',
                    }),
                IconColumn::make('is_featured')
                    ->label(__('admin.fields.is_featured'))
                    ->boolean(),
                TextColumn::make('duration_minutes')
                    ->label(__('admin.fields.duration_minutes'))
                    ->formatStateUsing(fn (int $state): string => Format::duration($state)),
                TextColumn::make('updated_at')
                    ->label(__('admin.fields.changed_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('estado_codigo')
                    ->label(__('admin.fields.status'))
                    ->options(TourForm::statusOptions()),
                TernaryFilter::make('is_featured')
                    ->label(__('admin.fields.is_featured')),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}

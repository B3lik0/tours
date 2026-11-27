<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Services\Currency;
use App\Services\TourContent;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'items.departure.tour.translations',
                'refunds',
            ]))
            ->columns([
                TextColumn::make('booking_code')
                    ->label(__('admin.bookings.fields.booking_code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('contact_name')
                    ->label(__('admin.bookings.fields.contact_name'))
                    ->searchable(),
                TextColumn::make('contact_email')
                    ->label(__('admin.bookings.fields.contact_email'))
                    ->searchable(),
                TextColumn::make('estado_codigo')
                    ->label(__('admin.bookings.fields.state'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('admin.bookings.order_status.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'confirmada' => 'success',
                        'cancelada', 'expirada' => 'gray',
                        'reembolsada', 'pagada_sin_cupo' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('refunds_attention')
                    ->label(__('admin.bookings.fields.refund_attention'))
                    ->badge()
                    ->color('danger')
                    ->getStateUsing(fn (Order $record): ?string => $record->refunds
                        ->contains('estado_codigo', 'fallido') ? __('admin.bookings.refund.attention') : null),
                TextColumn::make('total')
                    ->label(__('admin.bookings.fields.total'))
                    ->getStateUsing(fn (Order $record): string => Currency::format((int) $record->total, $record->moneda_codigo))
                    ->sortable(),
                TextColumn::make('tours')
                    ->label(__('admin.bookings.fields.tours'))
                    ->getStateUsing(fn (Order $record): string => $record->items
                        ->map(fn ($item) => $item->departure?->tour !== null
                            ? (TourContent::field($item->departure->tour, 'name', app()->getLocale()) ?? $item->departure->tour->slug)
                            : null)
                        ->filter()
                        ->unique()
                        ->implode(', ')),
                TextColumn::make('first_departure')
                    ->label(__('admin.bookings.fields.first_departure'))
                    ->getStateUsing(function (Order $record): string {
                        $first = $record->items
                            ->map(fn ($item) => $item->departure)
                            ->filter()
                            ->sortBy('starts_at')
                            ->first();

                        if ($first === null) {
                            return '—';
                        }

                        return $first->starts_at
                            ->copy()
                            ->setTimezone($first->tour->timezone)
                            ->format('Y-m-d H:i');
                    }),
                TextColumn::make('created_at')
                    ->label(__('admin.bookings.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('estado_codigo')
                    ->label(__('admin.bookings.fields.state'))
                    ->options(fn (): array => collect([
                        'pendiente',
                        'confirmada',
                        'expirada',
                        'pagada_sin_cupo',
                        'reembolsada',
                        'cancelada',
                    ])->mapWithKeys(fn (string $state): array => [
                        $state => __('admin.bookings.order_status.'.$state),
                    ])->all()),
                Filter::make('departure_date')
                    ->label(__('admin.bookings.fields.departure_date'))
                    ->form([
                        DatePicker::make('from')
                            ->label(__('admin.bookings.filters.from')),
                        DatePicker::make('until')
                            ->label(__('admin.bookings.filters.until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereHas(
                                'items.departure',
                                fn (Builder $departure) => $departure->whereDate('starts_at', '>=', $date)
                            ))
                            ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereHas(
                                'items.departure',
                                fn (Builder $departure) => $departure->whereDate('starts_at', '<=', $date)
                            ));
                    }),
                SelectFilter::make('moneda_codigo')
                    ->label(__('admin.bookings.fields.currency'))
                    ->options(fn (): array => collect(Currency::SUPPORTED)
                        ->mapWithKeys(fn (string $currency): array => [$currency => $currency])
                        ->all()),
                Filter::make('refund_attention')
                    ->label(__('admin.bookings.fields.refund_attention'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereHas(
                        'refunds',
                        fn (Builder $refunds) => $refunds->where('estado_codigo', 'fallido')
                    )),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label(__('admin.bookings.actions.view')),
            ]);
    }
}

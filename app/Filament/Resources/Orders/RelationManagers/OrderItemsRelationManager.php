<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Models\OrderItem;
use App\Services\Availability;
use App\Services\Currency;
use App\Services\Orders\CancellationException;
use App\Services\Orders\CancellationService;
use App\Services\Orders\RescheduleException;
use App\Services\Orders\RescheduleService;
use App\Services\TourContent;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OrderItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.bookings.sections.items');
    }

    public function table(Table $table): Table
    {
        $currency = $this->getOwnerRecord()->moneda_codigo;

        return $table
            ->recordTitleAttribute('id')
            ->modelLabel(__('admin.bookings.sections.items'))
            ->pluralModelLabel(__('admin.bookings.sections.items'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('departure')
                    ->label(__('admin.bookings.fields.departure'))
                    ->getStateUsing(function (OrderItem $record): string {
                        $departure = $record->departure;

                        return $departure === null
                            ? '—'
                            : $departure->starts_at
                                ->copy()
                                ->setTimezone($departure->tour->timezone)
                                ->format('Y-m-d H:i');
                    }),
                TextColumn::make('estado_codigo')
                    ->label(__('admin.bookings.fields.state'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('admin.bookings.item_status.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'confirmado' => 'success',
                        'cancelado' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('participants')
                    ->label(__('admin.bookings.fields.participants'))
                    ->getStateUsing(fn (OrderItem $record): string => $record->lines
                        ->map(fn ($line) => $line->name.' × '.$line->quantity.' · '.Currency::format((int) $line->public_price, $currency).' '.__('admin.bookings.fields.each').' · '.Currency::format((int) $line->public_price * (int) $line->quantity, $currency))
                        ->implode("\n"))
                    ->wrap(),
                TextColumn::make('subtotal')
                    ->label(__('admin.bookings.fields.subtotal'))
                    ->getStateUsing(fn (OrderItem $record): string => Currency::format((int) $record->subtotal, $currency)),
                TextColumn::make('base_prices')
                    ->label(__('admin.bookings.fields.base_prices'))
                    ->getStateUsing(fn (OrderItem $record): string => $record->lines
                        ->map(fn ($line) => $line->name.' · '.Currency::format((int) $line->base_price, $currency).' · '.($line->fee_percentage_bp / 100).'%')
                        ->implode("\n"))
                    ->wrap()
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin()),
            ])
            ->recordActions([
                $this->cancelAction(),
                $this->rescheduleAction(),
            ]);
    }

    private function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label(__('admin.bookings.actions.cancel_item'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (): bool => auth()->user()?->can('cancel', $this->getOwnerRecord()) ?? false)
            ->modalHeading(__('admin.bookings.cancel.heading'))
            ->modalDescription(__('admin.bookings.cancel.description'))
            ->modalSubmitActionLabel(__('admin.bookings.cancel.submit'))
            ->fillForm(fn (OrderItem $record): array => [
                'operator_initiated' => false,
                'amount' => (int) $record->subtotal,
                'reason' => __('admin.bookings.cancel.default_reason'),
                'request_token' => (string) Str::uuid(),
            ])
            ->schema([
                Checkbox::make('operator_initiated')
                    ->label(__('admin.bookings.cancel.operator'))
                    ->helperText(__('admin.bookings.cancel.operator_hint')),
                TextInput::make('amount')
                    ->label(__('admin.bookings.fields.refund_amount'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(fn (OrderItem $record): int => (int) $record->subtotal)
                    ->required()
                    ->helperText(__('admin.bookings.cancel.amount_hint')),
                Textarea::make('reason')
                    ->label(__('admin.bookings.fields.reason'))
                    ->required()
                    ->maxLength(255),
                Hidden::make('request_token')
                    ->default(fn (): string => (string) Str::uuid())
                    ->required(),
            ])
            ->action(function (OrderItem $record, array $data): void {
                try {
                    $result = app(CancellationService::class)->cancel(
                        $record,
                        (bool) ($data['operator_initiated'] ?? false),
                        (int) $data['amount'],
                        (string) $data['reason'],
                        (string) $data['request_token'],
                    );
                } catch (CancellationException $exception) {
                    Notification::make()
                        ->danger()
                        ->title(__('admin.bookings.cancel.failed'))
                        ->body($exception->getMessage())
                        ->send();

                    return;
                }

                if ($result->refundError !== null) {
                    Notification::make()
                        ->warning()
                        ->title(__('admin.bookings.cancel.cancelled_refund_failed'))
                        ->body($result->refundError)
                        ->send();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title(__('admin.bookings.cancel.done'))
                    ->send();
            });
    }

    private function rescheduleAction(): Action
    {
        return Action::make('reschedule')
            ->label(__('admin.bookings.actions.reschedule'))
            ->icon('heroicon-o-arrow-path')
            ->visible(fn (): bool => auth()->user()?->can('reschedule', $this->getOwnerRecord()) ?? false)
            ->modalHeading(__('admin.bookings.reschedule.heading'))
            ->modalDescription(__('admin.bookings.reschedule.description'))
            ->modalSubmitActionLabel(__('admin.bookings.reschedule.submit'))
            ->schema([
                Select::make('departure_id')
                    ->label(__('admin.bookings.fields.destination_departure'))
                    ->options(function (OrderItem $record): array {
                        $current = $record->departure;
                        $timezone = $current->tour->timezone;

                        return $current->tour->departures()
                            ->where('estado_codigo', 'abierta')
                            ->where('starts_at', '>', now())
                            ->whereKeyNot($current->id)
                            ->orderBy('starts_at')
                            ->get()
                            ->mapWithKeys(fn ($departure): array => [
                                $departure->id => $departure->starts_at
                                    ->copy()
                                    ->setTimezone($timezone)
                                    ->format('Y-m-d H:i')
                                    .' · '.__('admin.bookings.reschedule.remaining', [
                                        'remaining' => Availability::remaining($departure),
                                    ]),
                            ])
                            ->all();
                    })
                    ->required(),
            ])
            ->action(function (OrderItem $record, array $data): void {
                try {
                    $destination = app(RescheduleService::class)
                        ->reschedule($record, (int) $data['departure_id']);
                } catch (RescheduleException $exception) {
                    Notification::make()
                        ->danger()
                        ->title(__('admin.bookings.reschedule.failed'))
                        ->body($exception->getMessage())
                        ->send();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title(__('admin.bookings.reschedule.done'))
                    ->body($destination->starts_at
                        ->copy()
                        ->setTimezone($destination->tour->timezone)
                        ->format('Y-m-d H:i'))
                    ->send();
            });
    }
}

<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\Currency;
use App\Services\Orders\RefundException;
use App\Services\Orders\RefundService;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Str;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->booking_code;
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('refund')
                ->label(__('admin.bookings.refund.action'))
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->visible(fn (): bool => auth()->user()?->can('refund', $this->getRecord()) ?? false)
                ->modalHeading(__('admin.bookings.refund.heading'))
                ->modalDescription(__('admin.bookings.refund.description'))
                ->modalSubmitActionLabel(__('admin.bookings.refund.submit'))
                ->fillForm(fn (): array => [
                    'amount' => app(RefundService::class)->available($this->getRecord()),
                    'reason' => '',
                    'request_token' => (string) Str::uuid(),
                ])
                ->schema([
                    TextInput::make('amount')
                        ->label(__('admin.bookings.fields.refund_amount'))
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->required()
                        ->helperText(fn (): string => __('admin.bookings.refund.available', [
                            'amount' => Currency::format(
                                app(RefundService::class)->available($this->getRecord()),
                                $this->getRecord()->moneda_codigo,
                            ),
                        ])),
                    Textarea::make('reason')
                        ->label(__('admin.bookings.fields.reason'))
                        ->required()
                        ->maxLength(255),
                    Hidden::make('request_token')
                        ->default(fn (): string => (string) Str::uuid())
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var Order $order */
                    $order = $this->getRecord();

                    try {
                        app(RefundService::class)->refund(
                            $order,
                            (int) $data['amount'],
                            (string) $data['reason'],
                            (string) $data['request_token'],
                        );
                    } catch (RefundException $exception) {
                        Notification::make()
                            ->danger()
                            ->title(__('admin.bookings.refund.failed'))
                            ->body($exception->getMessage())
                            ->send();

                        return;
                    }

                    $this->record->refresh();

                    Notification::make()
                        ->success()
                        ->title(__('admin.bookings.refund.done'))
                        ->send();
                }),
        ];
    }
}

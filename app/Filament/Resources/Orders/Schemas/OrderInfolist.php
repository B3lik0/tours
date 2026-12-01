<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\Currency;
use Carbon\CarbonImmutable;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(__('admin.bookings.refund.attention'))
                ->description(__('admin.bookings.refund.attention_hint'))
                ->danger()
                ->visible(fn (Order $record): bool => $record->refunds()
                    ->where('estado_codigo', 'fallido')
                    ->exists()),
            Section::make(__('admin.bookings.sections.booking'))
                ->columns(2)
                ->schema([
                    TextEntry::make('booking_code')
                        ->label(__('admin.bookings.fields.booking_code'))
                        ->copyable(),
                    TextEntry::make('estado_codigo')
                        ->label(__('admin.bookings.fields.state'))
                        ->badge()
                        ->formatStateUsing(fn (string $state): string => __('admin.bookings.order_status.'.$state))
                        ->color(fn (string $state): string => match ($state) {
                            'confirmada' => 'success',
                            'cancelada', 'expirada' => 'gray',
                            'reembolsada', 'pagada_sin_cupo' => 'danger',
                            default => 'warning',
                        }),
                    TextEntry::make('contact_name')
                        ->label(__('admin.bookings.fields.contact_name')),
                    TextEntry::make('contact_email')
                        ->label(__('admin.bookings.fields.contact_email'))
                        ->copyable(),
                    TextEntry::make('contact_phone')
                        ->label(__('admin.bookings.fields.contact_phone'))
                        ->placeholder('—'),
                    TextEntry::make('total')
                        ->label(__('admin.bookings.fields.total'))
                        ->getStateUsing(fn (Order $record): string => Currency::format((int) $record->total, $record->moneda_codigo)),
                    TextEntry::make('created_at')
                        ->label(__('admin.bookings.fields.created_at'))
                        ->dateTime(),
                    TextEntry::make('terms_accepted_at')
                        ->label(__('admin.bookings.fields.terms_accepted_at'))
                        ->dateTime()
                        ->placeholder('—'),
                    TextEntry::make('invoice_requested_at')
                        ->label(__('admin.bookings.fields.invoice_requested'))
                        ->badge()
                        ->formatStateUsing(fn (?string $state): string => $state === null
                            ? __('admin.bookings.no')
                            : __('admin.bookings.yes').' · '.CarbonImmutable::parse($state)->locale(app()->getLocale())->isoFormat('LL'))
                        ->color(fn (?string $state): string => $state === null ? 'gray' : 'success'),
                ]),
            Section::make(__('admin.bookings.sections.payments'))
                ->schema([
                    RepeatableEntry::make('payments')
                        ->hiddenLabel()
                        ->placeholder(__('admin.bookings.empty'))
                        ->schema([
                            TextEntry::make('amount')
                                ->label(__('admin.bookings.fields.amount'))
                                ->formatStateUsing(fn (int $state, Payment $record): string => Currency::format($state, $record->moneda_codigo)),
                            TextEntry::make('estado_codigo')
                                ->label(__('admin.bookings.fields.state'))
                                ->badge()
                                ->formatStateUsing(fn (string $state): string => __('admin.bookings.payment_status.'.$state))
                                ->color(fn (string $state): string => match ($state) {
                                    'pagado' => 'success',
                                    'fallido' => 'danger',
                                    default => 'warning',
                                }),
                            TextEntry::make('stripe_payment_intent_id')
                                ->label(__('admin.bookings.fields.payment_intent'))
                                ->placeholder('—'),
                            TextEntry::make('created_at')
                                ->label(__('admin.bookings.fields.created_at'))
                                ->dateTime(),
                        ])
                        ->columns(4),
                ]),
            Section::make(__('admin.bookings.sections.refunds'))
                ->schema([
                    RepeatableEntry::make('refunds')
                        ->hiddenLabel()
                        ->placeholder(__('admin.bookings.empty'))
                        ->schema([
                            TextEntry::make('amount')
                                ->label(__('admin.bookings.fields.amount'))
                                ->formatStateUsing(fn (int $state, Refund $record): string => Currency::format($state, $record->moneda_codigo)),
                            TextEntry::make('estado_codigo')
                                ->label(__('admin.bookings.fields.state'))
                                ->badge()
                                ->formatStateUsing(fn (string $state): string => __('admin.bookings.refund_status.'.$state))
                                ->color(fn (string $state): string => match ($state) {
                                    'completado' => 'success',
                                    'fallido' => 'danger',
                                    default => 'warning',
                                }),
                            TextEntry::make('reason')
                                ->label(__('admin.bookings.fields.reason'))
                                ->placeholder('—'),
                            TextEntry::make('created_at')
                                ->label(__('admin.bookings.fields.created_at'))
                                ->dateTime(),
                        ])
                        ->columns(4),
                ]),
            Section::make(__('admin.bookings.sections.warnings'))
                ->schema([
                    RepeatableEntry::make('warningAcks')
                        ->hiddenLabel()
                        ->placeholder(__('admin.bookings.empty'))
                        ->schema([
                            TextEntry::make('copied_text')
                                ->label(__('admin.bookings.fields.warning_text')),
                            TextEntry::make('accepted_at')
                                ->label(__('admin.bookings.fields.accepted_at'))
                                ->dateTime()
                                ->placeholder('—'),
                        ])
                        ->columns(2),
                ]),
            Section::make(__('admin.bookings.sections.audit'))
                ->schema([
                    RepeatableEntry::make('auditLogs')
                        ->hiddenLabel()
                        ->placeholder(__('admin.bookings.empty'))
                        ->state(fn (Order $record) => $record->auditLogs()
                            ->with('actor')
                            ->latest('id')
                            ->get())
                        ->schema([
                            TextEntry::make('created_at')
                                ->label(__('admin.bookings.fields.created_at'))
                                ->dateTime(),
                            TextEntry::make('actor.name')
                                ->label(__('admin.bookings.fields.actor'))
                                ->placeholder('—'),
                            TextEntry::make('action')
                                ->label(__('admin.bookings.fields.action'))
                                ->badge(),
                            TextEntry::make('after_snapshot')
                                ->label(__('admin.bookings.fields.details'))
                                ->placeholder('—')
                                ->limit(160),
                        ])
                        ->columns(4),
                ]),
        ]);
    }
}

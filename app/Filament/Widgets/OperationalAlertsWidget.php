<?php

namespace App\Filament\Widgets;

use App\Models\OperationalAlert as OperationalAlertRecord;
use App\Services\Admin\AuditLogger;
use App\Services\Alerts\SchedulerHeartbeat;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Unresolved operational alerts for the dashboard. Admin only: staff can run
 * bookings but must not see money-flow incidents or resolve them.
 */
class OperationalAlertsWidget extends TableWidget
{
    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        // The dashboard is another chance to notice a dead cron.
        if (auth()->user()?->isAdmin()) {
            SchedulerHeartbeat::alertIfStale();
        }
    }

    protected function getTableHeading(): string|Htmlable|null
    {
        return __('admin.alerts.title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(OperationalAlertRecord::query()->whereNull('resolved_at'))
            ->defaultSort('occurred_at', 'desc')
            ->description(fn (): string => __('admin.alerts.critical_pending', [
                'count' => OperationalAlertRecord::query()
                    ->whereNull('resolved_at')
                    ->whereIn('severity', ['error', 'critical'])
                    ->count(),
            ]))
            ->emptyStateHeading(__('admin.alerts.empty'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('admin.alerts.columns.code'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('severity')
                    ->label(__('admin.alerts.columns.severity'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('admin.alerts.severities.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'critical' => 'danger',
                        'error' => 'warning',
                        'warning' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('title')
                    ->label(__('admin.alerts.columns.title'))
                    ->wrap(),
                TextColumn::make('occurred_at')
                    ->label(__('admin.alerts.columns.occurred_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('occurrences')
                    ->label(__('admin.alerts.columns.occurrences'))
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('resolve')
                    ->label(__('admin.alerts.actions.resolve'))
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (OperationalAlertRecord $record): void {
                        abort_unless(auth()->user()?->isAdmin(), 403);

                        $before = [
                            'resolved_at' => $record->resolved_at?->toIso8601String(),
                            'resolved_by' => $record->resolved_by,
                        ];

                        $record->forceFill([
                            'resolved_at' => now(),
                            'resolved_by' => auth()->id(),
                        ])->save();

                        app(AuditLogger::class)->log('alert.resolved', 'operational_alert', $record->id, $before, [
                            'resolved_at' => $record->resolved_at?->toIso8601String(),
                            'resolved_by' => $record->resolved_by,
                        ]);

                        Notification::make()
                            ->success()
                            ->title(__('admin.alerts.actions.resolved'))
                            ->send();
                    }),
            ]);
    }
}

<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use App\Services\Admin\TeamException;
use App\Services\Admin\TeamManager;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.team.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('admin.team.fields.email'))
                    ->searchable(),
                TextColumn::make('rol_id')
                    ->label(__('admin.team.fields.role'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('admin.team.roles.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'admin' => 'success',
                        'staff' => 'info',
                        default => 'gray',
                    }),
                IconColumn::make('activo')
                    ->label(__('admin.team.fields.active'))
                    ->boolean(),
                IconColumn::make('email_verified')
                    ->label(__('admin.team.fields.email_verified'))
                    ->getStateUsing(fn (User $record): bool => $record->email_verified_at !== null)
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('admin.team.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                // Team first: customers only appear when the admin asks for them.
                SelectFilter::make('audience')
                    ->label(__('admin.team.filters.audience'))
                    ->options([
                        'team' => __('admin.team.filters.audience_team'),
                        'customers' => __('admin.team.filters.audience_customers'),
                        'all' => __('admin.team.filters.audience_all'),
                    ])
                    ->default('team')
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? 'team') {
                            'customers' => $query->where('rol_id', 'customer'),
                            'all' => $query,
                            default => $query->whereIn('rol_id', TeamManager::TEAM_ROLES),
                        };
                    }),
                SelectFilter::make('rol_id')
                    ->label(__('admin.team.fields.role'))
                    ->options(fn (): array => collect(TeamManager::ROLES)
                        ->mapWithKeys(fn (string $role): array => [$role => __('admin.team.roles.'.$role)])
                        ->all()),
                TernaryFilter::make('activo')
                    ->label(__('admin.team.fields.active'))
                    ->trueLabel(__('admin.team.fields.active'))
                    ->falseLabel(__('admin.team.fields.inactive'))
                    ->placeholder(__('admin.team.filters.all')),
            ])
            ->recordActions([
                self::changeRoleAction(),
                self::promoteAction(),
                self::deactivateAction(),
                self::reactivateAction(),
                self::sendResetLinkAction(),
            ]);
    }

    private static function changeRoleAction(): Action
    {
        return Action::make('changeRole')
            ->label(__('admin.team.actions.change_role'))
            ->icon('heroicon-o-identification')
            ->authorize('changeRole')
            ->visible(fn (User $record): bool => $record->hasRole('admin', 'staff'))
            ->modalHeading(fn (User $record): string => __('admin.team.change_role.heading', ['name' => $record->name]))
            ->modalDescription(__('admin.team.change_role.description'))
            ->modalSubmitActionLabel(__('admin.team.actions.save_role'))
            ->schema([
                Select::make('role')
                    ->label(__('admin.team.fields.role'))
                    ->options(fn (User $record): array => collect(TeamManager::TEAM_ROLES)
                        ->reject(fn (string $role): bool => $role === $record->rol_id)
                        ->mapWithKeys(fn (string $role): array => [$role => __('admin.team.roles.'.$role)])
                        ->all())
                    ->required(),
            ])
            ->action(fn (User $record, array $data) => self::changeRole($record, (string) $data['role']));
    }

    private static function promoteAction(): Action
    {
        return Action::make('promote')
            ->label(__('admin.team.actions.promote'))
            ->icon('heroicon-o-user-plus')
            ->color('success')
            ->authorize('changeRole')
            ->visible(fn (User $record): bool => $record->hasRole('customer'))
            ->modalHeading(fn (User $record): string => __('admin.team.promote.heading', ['name' => $record->name]))
            ->modalDescription(__('admin.team.promote.description'))
            ->modalSubmitActionLabel(__('admin.team.actions.promote'))
            ->schema([
                Select::make('role')
                    ->label(__('admin.team.fields.role'))
                    ->options(fn (): array => collect(TeamManager::TEAM_ROLES)
                        ->mapWithKeys(fn (string $role): array => [$role => __('admin.team.roles.'.$role)])
                        ->all())
                    ->default('staff')
                    ->required(),
            ])
            ->action(fn (User $record, array $data) => self::changeRole($record, (string) $data['role']));
    }

    private static function deactivateAction(): Action
    {
        return Action::make('deactivate')
            ->label(__('admin.team.actions.deactivate'))
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->authorize('deactivate')
            ->visible(fn (User $record): bool => $record->activo)
            ->requiresConfirmation()
            ->modalHeading(fn (User $record): string => __('admin.team.deactivate.heading', ['name' => $record->name]))
            ->modalDescription(__('admin.team.deactivate.description'))
            ->modalSubmitActionLabel(__('admin.team.actions.deactivate'))
            ->action(function (User $record): void {
                try {
                    app(TeamManager::class)->deactivate($record);
                } catch (TeamException $exception) {
                    self::blocked($exception);

                    return;
                }

                Notification::make()
                    ->success()
                    ->title(__('admin.team.deactivated'))
                    ->send();
            });
    }

    private static function reactivateAction(): Action
    {
        return Action::make('reactivate')
            ->label(__('admin.team.actions.reactivate'))
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->authorize('reactivate')
            ->visible(fn (User $record): bool => ! $record->activo)
            ->requiresConfirmation()
            ->modalHeading(fn (User $record): string => __('admin.team.reactivate.heading', ['name' => $record->name]))
            ->modalDescription(__('admin.team.reactivate.description'))
            ->modalSubmitActionLabel(__('admin.team.actions.reactivate'))
            ->action(function (User $record): void {
                try {
                    app(TeamManager::class)->reactivate($record);
                } catch (TeamException $exception) {
                    self::blocked($exception);

                    return;
                }

                Notification::make()
                    ->success()
                    ->title(__('admin.team.reactivated'))
                    ->send();
            });
    }

    private static function sendResetLinkAction(): Action
    {
        return Action::make('sendResetLink')
            ->label(__('admin.team.actions.send_reset'))
            ->icon('heroicon-o-envelope')
            ->authorize('sendPasswordResetLink')
            ->requiresConfirmation()
            ->modalHeading(fn (User $record): string => __('admin.team.reset.heading', ['name' => $record->name]))
            ->modalDescription(fn (User $record): string => __('admin.team.reset.description', ['email' => $record->email]))
            ->modalSubmitActionLabel(__('admin.team.actions.send_reset'))
            ->action(function (User $record): void {
                try {
                    app(TeamManager::class)->sendPasswordResetLink($record);
                } catch (TeamException $exception) {
                    self::blocked($exception);

                    return;
                }

                Notification::make()
                    ->success()
                    ->title(__('admin.team.reset.neutral'))
                    ->send();
            });
    }

    private static function changeRole(User $record, string $role): void
    {
        try {
            app(TeamManager::class)->changeRole($record, $role);
        } catch (TeamException $exception) {
            self::blocked($exception);

            return;
        }

        Notification::make()
            ->success()
            ->title(__('admin.team.role_changed'))
            ->send();
    }

    private static function blocked(TeamException $exception): void
    {
        Notification::make()
            ->danger()
            ->title(__('admin.team.errors.blocked'))
            ->body($exception->getMessage())
            ->send();
    }
}

<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\Admin\TeamException;
use App\Services\Admin\TeamManager;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('createMember')
                ->label(__('admin.team.actions.create'))
                ->icon('heroicon-o-user-plus')
                ->authorize(fn (): bool => auth()->user()?->can('create', User::class) ?? false)
                ->modalHeading(__('admin.team.create.heading'))
                ->modalDescription(__('admin.team.create.description'))
                ->modalSubmitActionLabel(__('admin.team.actions.create'))
                ->fillForm(fn (): array => ['role' => 'staff', 'language' => 'es'])
                ->schema([
                    TextInput::make('name')
                        ->label(__('admin.team.fields.name'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label(__('admin.team.fields.email'))
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(User::class, 'email'),
                    Select::make('role')
                        ->label(__('admin.team.fields.role'))
                        ->options(fn (): array => collect(TeamManager::TEAM_ROLES)
                            ->mapWithKeys(fn (string $role): array => [$role => __('admin.team.roles.'.$role)])
                            ->all())
                        ->required(),
                    Select::make('language')
                        ->label(__('admin.team.fields.language'))
                        ->options([
                            'es' => __('admin.team.languages.es'),
                            'en' => __('admin.team.languages.en'),
                        ])
                        ->required(),
                ])
                ->action(function (array $data): void {
                    try {
                        app(TeamManager::class)->createMember(
                            (string) $data['name'],
                            (string) $data['email'],
                            (string) $data['role'],
                            (string) $data['language'],
                        );
                    } catch (TeamException $exception) {
                        Notification::make()
                            ->danger()
                            ->title(__('admin.team.errors.blocked'))
                            ->body($exception->getMessage())
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('admin.team.created'))
                        ->body(__('admin.team.created_hint', ['email' => $data['email']]))
                        ->send();
                }),
        ];
    }
}

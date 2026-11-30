<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 50;

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('admin.team.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.team.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.team.plural');
    }

    public static function getRecordTitle(?Model $record): string
    {
        if (! $record instanceof User) {
            return (string) parent::getRecordTitle($record);
        }

        return $record->name;
    }

    public static function canCreate(): bool
    {
        // Accounts are created only through the "create member" header action.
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
}

<?php

namespace App\Filament\Resources\Tours;

use App\Filament\Resources\Tours\Pages\CreateTour;
use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\Pages\ListTours;
use App\Filament\Resources\Tours\Pages\ManageTourPrices;
use App\Filament\Resources\Tours\RelationManagers\CategoriesRelationManager;
use App\Filament\Resources\Tours\RelationManagers\DeparturesRelationManager;
use App\Filament\Resources\Tours\RelationManagers\MediaRelationManager;
use App\Filament\Resources\Tours\RelationManagers\WarningsRelationManager;
use App\Filament\Resources\Tours\Schemas\TourForm;
use App\Filament\Resources\Tours\Tables\ToursTable;
use App\Models\Tour;
use App\Services\TourContent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class TourResource extends Resource
{
    protected static ?string $model = Tour::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return TourForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ToursTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            MediaRelationManager::class,
            CategoriesRelationManager::class,
            DeparturesRelationManager::class,
            WarningsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTours::route('/'),
            'create' => CreateTour::route('/create'),
            'edit' => EditTour::route('/{record}/edit'),
            'prices' => ManageTourPrices::route('/{record}/prices'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('admin.tour.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.tour.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.tours');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.catalogue');
    }

    public static function getRecordTitle(?Model $record): string
    {
        if (! $record instanceof Tour) {
            return parent::getRecordTitle($record);
        }

        return TourContent::field($record, 'name', app()->getLocale()) ?? $record->slug;
    }
}

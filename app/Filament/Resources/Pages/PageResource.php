<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Pages\Pages\PreviewPage;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return PageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('admin.cms.fields.title'))
                    ->getStateUsing(fn (Page $record): string => self::title($record))
                    ->wrap(),
                TextColumn::make('estado_codigo')
                    ->label(__('admin.cms.state'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('admin.status.'.$state))
                    ->color(fn (string $state): string => $state === 'publicado' ? 'success' : 'warning'),
                TextColumn::make('updatedBy.name')
                    ->label(__('admin.cms.fields.updated_by'))
                    ->placeholder('-'),
                TextColumn::make('updated_at')
                    ->label(__('admin.cms.fields.updated_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'edit' => EditPage::route('/{record}/edit'),
            'preview' => PreviewPage::route('/{record}/preview'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('admin.cms.page');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.cms.pages');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.cms.pages');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.cms.group');
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof Page ? self::title($record) : (string) $record?->getKey();
    }

    private static function title(Page $page): string
    {
        $translation = $page->translation(app()->getLocale())
            ?? $page->translation('es');

        return $translation?->title ?? $page->slug;
    }
}

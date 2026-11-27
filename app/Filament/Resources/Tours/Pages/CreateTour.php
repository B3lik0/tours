<?php

namespace App\Filament\Resources\Tours\Pages;

use App\Filament\Resources\Tours\Schemas\TourForm;
use App\Filament\Resources\Tours\TourResource;
use App\Services\Admin\AuditLogger;
use Filament\Resources\Pages\CreateRecord;

class CreateTour extends CreateRecord
{
    protected static string $resource = TourResource::class;

    /** @var array<string, mixed> */
    protected array $translations = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->translations = $data['translations'] ?? [];
        unset($data['translations']);

        $data['estado_codigo'] = 'borrador';
        $data['is_featured'] = false;
        $data['featured_order'] = null;

        return $data;
    }

    protected function afterCreate(): void
    {
        TourForm::persistTranslations($this->record, $this->translations);

        app(AuditLogger::class)->log(
            'tour.created',
            'tour',
            $this->record->id,
            null,
            ['slug' => $this->record->slug, 'estado_codigo' => $this->record->estado_codigo],
        );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->record]);
    }
}

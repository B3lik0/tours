<?php

namespace App\Filament\Resources\Tours\Pages;

use App\Filament\Resources\Tours\Schemas\TourForm;
use App\Filament\Resources\Tours\TourResource;
use App\Models\OrderItem;
use App\Models\Tour;
use App\Services\Admin\AuditLogger;
use App\Services\Admin\TourPublisher;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class EditTour extends EditRecord
{
    protected static string $resource = TourResource::class;

    /** @var array<string, mixed> */
    protected array $translations = [];

    /** @var array<string, mixed> */
    protected array $translationsBefore = [];

    /** @var array<string, mixed> */
    protected array $tourBefore = [];

    protected ?string $statusBefore = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['es', 'en'] as $locale) {
            $translation = $this->record->translations()
                ->where('idioma_codigo', $locale)
                ->first();

            $this->translationsBefore[$locale] = $translation?->only([
                'name',
                'summary',
                'description',
                'includes',
                'excludes',
                'location',
                'meeting_point',
                'arrival_instructions',
            ]) ?? [];

            $data['translations'][$locale] = $this->translationsBefore[$locale];
        }

        $data['idiomas'] = $this->record->idiomas()->pluck('codigo')->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->translations = $data['translations'] ?? [];
        unset($data['translations']);

        $user = auth()->user();
        $newStatus = $data['estado_codigo'] ?? $this->record->estado_codigo;

        if ($newStatus !== $this->record->estado_codigo) {
            if (! $user?->isAdmin()) {
                throw ValidationException::withMessages([
                    'data.estado_codigo' => __('admin.forbidden'),
                ]);
            }

            if ($newStatus === 'publicado') {
                TourPublisher::assertPublishable($this->record);
            }

            $this->statusBefore = $this->record->estado_codigo;
        }

        if (! $user?->isAdmin()) {
            $featuredChanged = (array_key_exists('is_featured', $data) && (bool) $data['is_featured'] !== (bool) $this->record->is_featured)
                || (array_key_exists('featured_order', $data) && (int) $data['featured_order'] !== (int) $this->record->featured_order);

            if ($featuredChanged) {
                throw ValidationException::withMessages([
                    'data.is_featured' => __('admin.forbidden'),
                ]);
            }

            unset($data['is_featured'], $data['featured_order']);
        }

        $this->tourBefore = Arr::only($this->record->getAttributes(), [
            'slug',
            'estado_codigo',
            'duration_minutes',
            'timezone',
            'booking_cutoff_hours',
            'cancellation_hours',
            'min_people',
            'max_people',
            'requires_adult',
            'is_featured',
            'featured_order',
        ]);

        return $data;
    }

    protected function afterSave(): void
    {
        TourForm::persistTranslations($this->record, $this->translations);

        $audit = app(AuditLogger::class);

        $audit->log(
            'tour.updated',
            'tour',
            $this->record->id,
            $this->tourBefore,
            Arr::only($this->record->getAttributes(), array_keys($this->tourBefore)),
        );

        if ($this->statusBefore !== null) {
            $audit->log(
                'tour.status.updated',
                'tour',
                $this->record->id,
                ['estado_codigo' => $this->statusBefore],
                ['estado_codigo' => $this->record->estado_codigo],
            );
        }

        if ($this->translations !== $this->translationsBefore) {
            $audit->log(
                'tour.content.updated',
                'tour',
                $this->record->id,
                $this->translationsBefore,
                $this->translations,
            );
        }
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label(__('admin.actions.preview'))
                ->icon('heroicon-o-eye')
                ->url(fn (): string => route('admin.tours.preview', [
                    'tour' => $this->record,
                    'locale' => app()->getLocale(),
                ]))
                ->openUrlInNewTab(),
            Action::make('prices')
                ->label(__('admin.actions.prices'))
                ->icon('heroicon-o-banknotes')
                ->url(fn (): string => TourResource::getUrl('prices', ['record' => $this->record]))
                ->visible(fn (): bool => auth()->user()?->can('updatePrices', $this->record) ?? false),
            DeleteAction::make()
                ->visible(fn (): bool => auth()->user()?->can('delete', $this->record) ?? false)
                ->action(function (Tour $record): void {
                    abort_unless(auth()->user()?->can('delete', $record), 403);

                    $hasOrders = OrderItem::query()
                        ->whereHas('departure', fn ($query) => $query->where('tour_id', $record->id))
                        ->exists();

                    if ($hasOrders) {
                        Notification::make()
                            ->danger()
                            ->title(__('admin.tours.delete_blocked'))
                            ->send();

                        return;
                    }

                    $record->delete();

                    app(AuditLogger::class)->log('tour.deleted', 'tour', $record->id, ['slug' => $record->slug], null);

                    Notification::make()
                        ->success()
                        ->title(__('admin.tours.deleted'))
                        ->send();

                    $this->redirect(TourResource::getUrl('index'));
                }),
        ];
    }
}

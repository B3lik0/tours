<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Models\Page;
use App\Services\Admin\AuditLogger;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    /** @var array<string, mixed> */
    protected array $translations = [];

    /** @var array<string, mixed> */
    protected array $pageBefore = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['es', 'en'] as $locale) {
            $translation = $this->record->translations()
                ->where('idioma_codigo', $locale)
                ->first();

            $data['translations'][$locale] = [
                'title' => $translation?->title,
                'body' => $translation?->body,
            ];
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->translations = $data['translations'] ?? [];
        unset($data['translations']);

        $this->pageBefore = $this->snapshot($this->record);

        $user = auth()->user();
        $newState = $data['estado_codigo'] ?? $this->record->estado_codigo;

        if (! $user?->isAdmin()) {
            // Staff edits content of drafts only and can never change the state.
            if ($this->record->estado_codigo !== 'borrador' || $newState !== 'borrador') {
                throw ValidationException::withMessages([
                    'data.estado_codigo' => __('admin.forbidden'),
                ]);
            }
        }

        $data['updated_by'] = $user?->id;

        return $data;
    }

    protected function afterSave(): void
    {
        PageForm::persistTranslations($this->record, $this->translations);

        $this->record->refresh()->load('translations');

        app(AuditLogger::class)->log(
            'page.updated',
            'page',
            $this->record->id,
            $this->pageBefore,
            $this->snapshot($this->record),
        );
    }

    /**
     * Snapshots never store the body twice: length plus hash is enough to
     * prove what changed without duplicating legal texts in the audit log.
     *
     * @return array<string, mixed>
     */
    private function snapshot(Page $page): array
    {
        $translations = [];

        foreach (['es', 'en'] as $locale) {
            $translation = $page->translations->firstWhere('idioma_codigo', $locale);
            $body = (string) ($translation?->body ?? '');

            $translations[$locale] = [
                'title' => $translation?->title,
                'body_length' => mb_strlen($body),
                'body_hash' => $body === '' ? null : hash('sha256', $body),
            ];
        }

        return [
            'slug' => $page->slug,
            'estado_codigo' => $page->estado_codigo,
            'is_legal' => (bool) $page->is_legal,
            'translations' => $translations,
        ];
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
                ->url(fn (): string => PageResource::getUrl('preview', ['record' => $this->record]))
                ->openUrlInNewTab(),
        ];
    }
}

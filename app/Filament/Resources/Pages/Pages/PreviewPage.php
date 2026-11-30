<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Services\Content\HtmlSanitizer;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;

class PreviewPage extends ResourcePage
{
    protected static string $resource = PageResource::class;

    #[Locked]
    public string $previewTitle = '';

    #[Locked]
    public string $previewBody = '';

    public function mount(int|string $record): void
    {
        $page = $this->resolveRecord($record);

        abort_unless(auth()->user()?->can('view', $page), 403);

        $locale = request()->query('locale');
        $locale = in_array($locale, ['es', 'en'], true) ? $locale : app()->getLocale();
        $other = $locale === 'es' ? 'en' : 'es';

        $page->load('translations');
        $translation = $page->translation($locale) ?? $page->translation($other);

        foreach ([$locale, $other] as $candidate) {
            $candidateTranslation = $page->translation($candidate);

            if ($candidateTranslation !== null && trim((string) $candidateTranslation->body) !== '') {
                $translation = $candidateTranslation;

                break;
            }
        }

        $this->previewTitle = $translation?->title ?: $page->slug;
        $this->previewBody = app(HtmlSanitizer::class)->sanitize($translation?->body);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make(__('admin.cms.preview_notice'))
                ->size(TextSize::Small)
                ->color('gray'),
            Text::make(fn (): string => $this->previewTitle)
                ->size(TextSize::Large)
                ->weight(FontWeight::Bold),
            Html::make(fn (): string => $this->previewBody),
        ]);
    }

    public function render(): View
    {
        return parent::render()->response(static function ($response): void {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        });
    }

    public function getTitle(): string
    {
        return __('admin.actions.preview');
    }

    public function getBreadcrumb(): string
    {
        return __('admin.actions.preview');
    }
}

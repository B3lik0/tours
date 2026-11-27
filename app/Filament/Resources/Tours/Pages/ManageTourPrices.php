<?php

namespace App\Filament\Resources\Tours\Pages;

use App\Filament\Resources\Tours\TourResource;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\Admin\PriceAdmin;
use App\Services\Currency;
use App\Services\PriceResolver;
use App\Services\TourContent;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;

class ManageTourPrices extends Page
{
    use InteractsWithRecord;

    protected static string $resource = TourResource::class;

    protected string $view = 'filament.pages.tour-prices';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless(auth()->user()?->can('updatePrices', $this->getRecord()), 403);

        $this->form->fill($this->initialData());
    }

    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof Tour
            && (bool) (auth()->user()?->can('updatePrices', $record) ?? false);
    }

    public function getTitle(): string
    {
        return __('admin.prices.title');
    }

    public function getHeading(): string
    {
        return __('admin.prices.heading', [
            'tour' => TourContent::field($this->getRecord(), 'name', app()->getLocale()) ?? $this->getRecord()->slug,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $components = [];

        foreach ($this->categories() as $category) {
            $fields = [];

            foreach (['MXN', 'USD'] as $currency) {
                $fields[] = TextInput::make("prices.{$category->id}.{$currency}")
                    ->label(__('admin.prices.base', ['currency' => $currency]))
                    ->numeric()
                    ->minValue(0)
                    ->step(0.01)
                    ->helperText(__('admin.prices.override_hint'));
                $fields[] = Placeholder::make("public.{$category->id}.{$currency}")
                    ->label(__('admin.prices.public').' '.$currency)
                    ->content(function (Get $get) use ($category, $currency): string {
                        $value = $get("prices.{$category->id}.{$currency}");

                        if (! filled($value)) {
                            return '—';
                        }

                        $public = PriceResolver::publicPrice((int) round(((float) $value) * 100), $currency);

                        return Currency::format($public, $currency);
                    });
            }

            $components[] = Section::make(TourContent::categoryName($category, app()->getLocale()))
                ->columns(2)
                ->schema($fields);
        }

        if ($components === []) {
            $components[] = Section::make(__('admin.prices.no_categories'));
        }

        return $schema
            ->components($components)
            ->statePath('data');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('savePrices')
                ->label(__('admin.actions.save'))
                ->icon('heroicon-o-check')
                ->requiresConfirmation()
                ->modalDescription(__('admin.prices.confirmation'))
                ->action(fn () => $this->save()),
        ];
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->can('updatePrices', $this->getRecord()), 403);

        $state = $this->form->getState();
        $priceAdmin = app(PriceAdmin::class);

        foreach ($this->categories() as $category) {
            foreach (['MXN', 'USD'] as $currency) {
                $value = $state['prices'][$category->id][$currency] ?? null;

                if (! filled($value)) {
                    continue;
                }

                $priceAdmin->setCategoryPrice($category, $currency, (int) round(((float) $value) * 100));
            }
        }

        Notification::make()->success()->title(__('admin.prices.saved'))->send();
    }

    /**
     * @return Collection<int, ParticipantCategory>
     */
    private function categories()
    {
        return $this->getRecord()
            ->categories()
            ->with('translations')
            ->orderBy('position')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function initialData(): array
    {
        $prices = [];

        foreach ($this->categories() as $category) {
            foreach (['MXN', 'USD'] as $currency) {
                $base = $category->prices()
                    ->where('moneda_codigo', $currency)
                    ->value('base_price');

                $prices[$category->id][$currency] = $base === null ? null : ((int) $base) / 100;
            }
        }

        return ['prices' => $prices];
    }
}

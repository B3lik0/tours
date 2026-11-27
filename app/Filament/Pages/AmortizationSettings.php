<?php

namespace App\Filament\Pages;

use App\Models\FeeAmortizationConfig;
use App\Services\Admin\PriceAdmin;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AmortizationSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-percent-badge';

    protected static ?int $navigationSort = 30;

    protected string $view = 'filament.pages.amortization-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        foreach (['MXN', 'USD'] as $currency) {
            FeeAmortizationConfig::firstOrCreate(
                ['moneda_codigo' => $currency],
                ['percentage_bp' => 0, 'rounding_rule' => 'ceil'],
            );
        }

        $this->form->fill([
            'MXN' => $this->config('MXN')->only(['percentage_bp', 'rounding_rule']),
            'USD' => $this->config('USD')->only(['percentage_bp', 'rounding_rule']),
        ]);
    }

    public static function canAccess(): bool
    {
        return (bool) (auth()->user()?->isAdmin() ?? false);
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.amortization');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.catalogue');
    }

    public function getTitle(): string
    {
        return __('admin.amortization.title');
    }

    public function getHeading(): string
    {
        return __('admin.amortization.heading');
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];

        foreach (['MXN', 'USD'] as $currency) {
            $sections[] = Section::make($currency)
                ->columns(2)
                ->schema([
                    TextInput::make("{$currency}.percentage_bp")
                        ->label(__('admin.amortization.percentage'))
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(9999)
                        ->required(),
                    Select::make("{$currency}.rounding_rule")
                        ->label(__('admin.fields.rounding_rule'))
                        ->options([
                            'ceil' => __('admin.rounding.ceil'),
                            'floor' => __('admin.rounding.floor'),
                            'round' => __('admin.rounding.round'),
                        ])
                        ->required(),
                ]);
        }

        return $schema
            ->components($sections)
            ->statePath('data');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveAmortization')
                ->label(__('admin.actions.save'))
                ->icon('heroicon-o-check')
                ->requiresConfirmation()
                ->modalDescription(fn (): string => $this->effectSummary())
                ->action(fn () => $this->save()),
        ];
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $state = $this->form->getState();
        $priceAdmin = app(PriceAdmin::class);

        foreach (['MXN', 'USD'] as $currency) {
            $priceAdmin->updateAmortization(
                $this->config($currency),
                (int) $state[$currency]['percentage_bp'],
                (string) $state[$currency]['rounding_rule'],
            );
        }

        Notification::make()->success()->title(__('admin.amortization.saved'))->send();
    }

    public function effectSummary(): string
    {
        $parts = [];

        foreach (['MXN', 'USD'] as $currency) {
            $new = (int) ($this->data[$currency]['percentage_bp'] ?? 0);
            $old = (int) $this->config($currency)->percentage_bp;

            if ($new === $old) {
                continue;
            }

            $effect = __('admin.amortization.effect', [
                'percent' => number_format(($new - $old) / 100, 2, '.', ','),
                'currency' => $currency,
            ]);

            $parts[] = $effect.' ('.$old.' → '.$new.' bp)';
        }

        if ($parts === []) {
            return __('admin.amortization.confirmation');
        }

        return implode('; ', $parts).'. '.__('admin.amortization.confirmation');
    }

    private function config(string $currency): FeeAmortizationConfig
    {
        return FeeAmortizationConfig::query()->where('moneda_codigo', $currency)->firstOrFail();
    }
}

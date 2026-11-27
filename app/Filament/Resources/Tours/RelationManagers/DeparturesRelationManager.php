<?php

namespace App\Filament\Resources\Tours\RelationManagers;

use App\Models\Departure;
use App\Services\Admin\AuditLogger;
use App\Services\Admin\PriceAdmin;
use App\Services\Availability;
use App\Services\Currency;
use App\Services\PriceResolver;
use App\Services\TourContent;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class DeparturesRelationManager extends RelationManager
{
    protected static string $relationship = 'departures';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.departures.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DateTimePicker::make('starts_at')
                    ->label(__('admin.fields.starts_at'))
                    ->timezone(fn (): string => $this->getOwnerRecord()->timezone)
                    ->required(),
                TextInput::make('capacity')
                    ->label(__('admin.fields.capacity'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required(),
                Select::make('estado_codigo')
                    ->label(__('admin.fields.status'))
                    ->options([
                        'abierta' => __('admin.departure_status.abierta'),
                        'cerrada' => __('admin.departure_status.cerrada'),
                        'cancelada' => __('admin.departure_status.cancelada'),
                    ])
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('starts_at')
            ->modelLabel(__('admin.departures.title'))
            ->pluralModelLabel(__('admin.departures.title'))
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('starts_at')
                    ->label(__('admin.fields.starts_at'))
                    ->getStateUsing(fn (Departure $record): string => $record->starts_at
                        ->copy()
                        ->setTimezone($record->tour->timezone)
                        ->format('Y-m-d H:i'))
                    ->sortable(),
                TextColumn::make('capacity')
                    ->label(__('admin.fields.capacity')),
                TextColumn::make('remaining')
                    ->label(__('admin.fields.remaining'))
                    ->getStateUsing(fn (Departure $record): int => Availability::remaining($record)),
                TextColumn::make('estado_codigo')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('admin.departure_status.'.$state))
                    ->color(fn (string $state): string => $state === 'abierta' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('month')
                    ->label(__('admin.departures.month'))
                    ->options(function (): array {
                        $start = CarbonImmutable::now($this->getOwnerRecord()->timezone)->startOfMonth();
                        $options = ['' => __('admin.departures.all_months')];

                        foreach (range(-2, 12) as $offset) {
                            $month = $start->addMonths($offset);
                            $options[$month->format('Y-m')] = $month->translatedFormat('F Y');
                        }

                        return $options;
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if (blank($value)) {
                            return $query;
                        }

                        [$year, $month] = explode('-', $value);

                        return $query->whereYear('starts_at', $year)->whereMonth('starts_at', $month);
                    }),
            ])
            ->headerActions([
                CreateAction::make()
                    ->after(function (Departure $record): void {
                        app(AuditLogger::class)->log(
                            'departure.created',
                            'departure',
                            $record->id,
                            null,
                            ['starts_at' => $record->starts_at->toDateTimeString(), 'capacity' => $record->capacity],
                        );
                    }),
                Action::make('generateBatch')
                    ->label(__('admin.departures.batch'))
                    ->icon('heroicon-o-calendar-days')
                    ->modalWidth('xl')
                    ->schema([
                        DatePicker::make('from_date')
                            ->label(__('admin.departures.from'))
                            ->required(),
                        DatePicker::make('to_date')
                            ->label(__('admin.departures.to'))
                            ->required(),
                        CheckboxList::make('weekdays')
                            ->label(__('admin.departures.weekdays'))
                            ->options(collect(range(1, 7))
                                ->mapWithKeys(fn (int $day): array => [$day => __('admin.weekdays.'.$day)])
                                ->all())
                            ->columns(4)
                            ->default([1, 2, 3, 4, 5, 6, 7])
                            ->required(),
                        TagsInput::make('times')
                            ->label(__('admin.departures.times'))
                            ->helperText(__('admin.departures.times_hint'))
                            ->default(['05:00', '08:00'])
                            ->required(),
                        TextInput::make('capacity')
                            ->label(__('admin.departures.capacity'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required(),
                        TextInput::make('override_mxn')
                            ->label(__('admin.departures.override_mxn'))
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01),
                        TextInput::make('override_usd')
                            ->label(__('admin.departures.override_usd'))
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01),
                    ])
                    ->action(function (array $data): void {
                        $this->generateBatch($data);
                    }),
            ])
            ->recordActions([
                $this->pricesAction(),
                EditAction::make()
                    ->mutateDataUsing(function (array $data, Departure $record): array {
                        $capacity = (int) ($data['capacity'] ?? $record->capacity);
                        $used = $record->capacity - Availability::remaining($record);

                        if ($capacity < $used) {
                            throw ValidationException::withMessages([
                                'capacity' => __('admin.departures.capacity_below_booked', ['booked' => $used]),
                            ]);
                        }

                        return $data;
                    })
                    ->after(function (Departure $record): void {
                        app(AuditLogger::class)->updated('departure.updated', $record, ['capacity', 'estado_codigo', 'starts_at']);
                    }),
                Action::make('close')
                    ->label(__('admin.actions.close'))
                    ->icon('heroicon-o-lock-closed')
                    ->visible(fn (Departure $record): bool => $record->estado_codigo === 'abierta')
                    ->action(function (Departure $record): void {
                        abort_unless(auth()->user()?->can('update', $record), 403);

                        $record->update(['estado_codigo' => 'cerrada']);
                        app(AuditLogger::class)->updated('departure.closed', $record, ['estado_codigo']);

                        Notification::make()->success()->title(__('admin.departures.closed'))->send();
                    }),
                Action::make('open')
                    ->label(__('admin.actions.open'))
                    ->icon('heroicon-o-lock-open')
                    ->visible(fn (Departure $record): bool => $record->estado_codigo === 'cerrada')
                    ->action(function (Departure $record): void {
                        abort_unless(auth()->user()?->can('update', $record), 403);

                        $record->update(['estado_codigo' => 'abierta']);
                        app(AuditLogger::class)->updated('departure.opened', $record, ['estado_codigo']);

                        Notification::make()->success()->title(__('admin.departures.opened'))->send();
                    }),
                DeleteAction::make()
                    ->visible(fn (Departure $record): bool => auth()->user()?->can('delete', $record) ?? false)
                    ->action(function (Departure $record, DeleteAction $action): void {
                        abort_unless(auth()->user()?->can('delete', $record), 403);

                        if ($record->orderItems()->exists() || $record->holds()->exists()) {
                            Notification::make()->danger()->title(__('admin.departures.delete_blocked'))->send();
                            $action->cancel();

                            return;
                        }

                        $record->delete();

                        app(AuditLogger::class)->log(
                            'departure.deleted',
                            'departure',
                            $record->id,
                            ['starts_at' => $record->starts_at->toDateTimeString(), 'capacity' => $record->capacity],
                            null,
                        );

                        Notification::make()->success()->title(__('admin.departures.deleted'))->send();
                    }),
            ]);
    }

    private function pricesAction(): Action
    {
        return Action::make('departurePrices')
            ->label(__('admin.actions.departure_prices'))
            ->icon('heroicon-o-banknotes')
            ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
            ->requiresConfirmation()
            ->modalDescription(__('admin.prices.confirmation'))
            ->modalWidth('xl')
            ->fillForm(function (Departure $record): array {
                $prices = [];

                foreach ($record->tour->categories()->orderBy('position')->get() as $category) {
                    foreach (['MXN', 'USD'] as $currency) {
                        $override = $record->prices()
                            ->where('participant_category_id', $category->id)
                            ->where('moneda_codigo', $currency)
                            ->value('base_price');

                        $prices[$category->id][$currency] = $override === null ? null : ((int) $override) / 100;
                    }
                }

                return ['prices' => $prices];
            })
            ->schema(function (Departure $record): array {
                $components = [];

                foreach ($record->tour->categories()->orderBy('position')->get() as $category) {
                    foreach (['MXN', 'USD'] as $currency) {
                        $components[] = TextInput::make("prices.{$category->id}.{$currency}")
                            ->label(TourContent::categoryName($category, app()->getLocale()).' '.$currency)
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01)
                            ->helperText(__('admin.prices.override_hint'));
                        $components[] = Placeholder::make("public.{$category->id}.{$currency}")
                            ->label(__('admin.prices.public').' '.$currency)
                            ->content(function (Get $get) use ($category, $currency): string {
                                $value = $get("prices.{$category->id}.{$currency}");

                                if (! filled($value)) {
                                    return '—';
                                }

                                return Currency::format(
                                    PriceResolver::publicPrice((int) round(((float) $value) * 100), $currency),
                                    $currency,
                                );
                            });
                    }
                }

                return $components;
            })
            ->action(function (Departure $record, array $data): void {
                abort_unless(auth()->user()?->isAdmin(), 403);

                $priceAdmin = app(PriceAdmin::class);

                foreach ($record->tour->categories()->orderBy('position')->get() as $category) {
                    foreach (['MXN', 'USD'] as $currency) {
                        $value = $data['prices'][$category->id][$currency] ?? null;
                        $minor = filled($value) ? (int) round(((float) $value) * 100) : null;

                        $priceAdmin->setDeparturePrice($record, $category, $currency, $minor);
                    }
                }

                Notification::make()->success()->title(__('admin.prices.saved'))->send();
            });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function generateBatch(array $data): void
    {
        $tour = $this->getOwnerRecord();
        $timezone = $tour->timezone;

        $from = CarbonImmutable::parse((string) $data['from_date'], $timezone)->startOfDay();
        $to = CarbonImmutable::parse((string) $data['to_date'], $timezone)->startOfDay();

        if ($to->lt($from)) {
            throw ValidationException::withMessages(['to_date' => __('admin.departures.invalid_range')]);
        }

        $weekdays = array_map('intval', $data['weekdays'] ?? []);

        if ($weekdays === []) {
            throw ValidationException::withMessages(['weekdays' => __('admin.departures.weekdays')]);
        }

        $times = collect($data['times'] ?? [])
            ->map(fn ($time): string => trim((string) $time))
            ->filter()
            ->unique()
            ->values();

        foreach ($times as $time) {
            if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
                throw ValidationException::withMessages(['times' => __('admin.departures.invalid_time', ['time' => $time])]);
            }
        }

        $capacity = (int) $data['capacity'];
        $overrideMxn = filled($data['override_mxn'] ?? null) ? (int) round(((float) $data['override_mxn']) * 100) : null;
        $overrideUsd = filled($data['override_usd'] ?? null) ? (int) round(((float) $data['override_usd']) * 100) : null;

        $categories = $tour->categories()->orderBy('position')->get();
        $priceAdmin = app(PriceAdmin::class);

        $created = 0;
        $skipped = 0;

        for ($date = $from; $date->lte($to); $date = $date->addDay()) {
            if (! in_array($date->dayOfWeekIso, $weekdays, true)) {
                continue;
            }

            foreach ($times as $time) {
                $startsAt = CarbonImmutable::parse($date->format('Y-m-d').' '.$time, $timezone)->utc();

                $departure = Departure::firstOrCreate(
                    ['tour_id' => $tour->id, 'starts_at' => $startsAt->format('Y-m-d H:i:s')],
                    ['capacity' => $capacity, 'estado_codigo' => 'abierta'],
                );

                $departure->wasRecentlyCreated ? $created++ : $skipped++;

                if ($overrideMxn === null && $overrideUsd === null) {
                    continue;
                }

                foreach ($categories as $category) {
                    if ($overrideMxn !== null) {
                        $priceAdmin->setDeparturePrice($departure, $category, 'MXN', $overrideMxn);
                    }

                    if ($overrideUsd !== null) {
                        $priceAdmin->setDeparturePrice($departure, $category, 'USD', $overrideUsd);
                    }
                }
            }
        }

        app(AuditLogger::class)->log(
            'departure.batch.generated',
            'tour',
            $tour->id,
            null,
            [
                'from' => $from->format('Y-m-d'),
                'to' => $to->format('Y-m-d'),
                'created' => $created,
                'skipped' => $skipped,
            ],
        );

        Notification::make()
            ->success()
            ->title(__('admin.departures.batch_result', ['created' => $created, 'skipped' => $skipped]))
            ->send();
    }
}

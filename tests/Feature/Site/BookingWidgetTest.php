<?php

namespace Tests\Feature\Site;

use App\Livewire\BookingWidget;
use App\Models\Departure;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\Cart;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BookingWidgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
        $this->app->setLocale('es');
        session(['currency' => 'MXN']);
    }

    public function test_widget_shows_the_calendar_capacity_and_live_total(): void
    {
        $tour = $this->tour();
        $departure = $this->seededDeparture($tour);
        $adult = $this->adult($tour);

        $component = Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->set('date', $this->dateKey($tour, $departure))
            ->set('departureId', $departure->id)
            ->assertSee('Reserva tu lugar')
            ->assertSee('Lugares disponibles: 20')
            ->assertSee('1,500.00 MXN')
            ->assertSeeHtml('role="grid"')
            ->assertSeeHtml('aria-label="Calendario de fechas disponibles"')
            ->assertDontSeeHtml('<select')
            ->set('quantities', [$adult->id => 2])
            ->assertSee('3,000.00 MXN');

        $component->assertSet('quantities', [$adult->id => 2]);
    }

    public function test_widget_hides_dates_without_future_departures_after_the_cutoff(): void
    {
        $tour = $this->tour();

        Departure::query()->update(['starts_at' => now()->addHour()]);

        Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->assertSee('No hay fechas disponibles por ahora.')
            ->assertSet('date', '');
    }

    public function test_widget_exposes_exactly_the_bookable_dates_in_the_tour_timezone(): void
    {
        $tour = $this->tour();
        $tour->departures()->delete();

        $today = CarbonImmutable::now($tour->timezone)->startOfDay();

        // Two bookable days, one of them with two departures.
        $this->departureAt($tour, $today->addDays(2)->setTime(10, 0));
        $this->departureAt($tour, $today->addDays(3)->setTime(10, 0));
        $this->departureAt($tour, $today->addDays(3)->setTime(15, 0));

        // Excluded: fully booked, closed, past, and inside the booking cutoff.
        $this->departureAt($tour, $today->addDays(4)->setTime(10, 0), 0);
        $this->departureAt($tour, $today->addDays(5)->setTime(10, 0), 20, 'cerrada');
        $this->departureAt($tour, $today->subDay()->setTime(10, 0));
        $this->departureAt($tour, CarbonImmutable::now($tour->timezone)->addHours(2));

        $component = Livewire::test(BookingWidget::class, ['tour' => $tour]);

        $this->assertSame(
            [$today->addDays(2)->format('Y-m-d'), $today->addDays(3)->format('Y-m-d')],
            $component->instance()->availableDates()
        );

        $this->assertSame($today->addDays(2)->format('Y-m'), $component->instance()->firstMonth());
        $this->assertSame($today->addDays(3)->format('Y-m'), $component->instance()->lastMonth());
        $this->assertSame($today->addDays(2)->format('Y-m-d'), $component->get('date'));
    }

    public function test_selecting_a_date_exposes_time_slots_with_remaining_spots_and_full_departures(): void
    {
        $tour = $this->tour();
        $tour->departures()->delete();

        $day = CarbonImmutable::now($tour->timezone)->addDays(3)->startOfDay();
        $full = $this->departureAt($tour, $day->setTime(8, 0), 0);
        $low = $this->departureAt($tour, $day->setTime(11, 0), 3);
        $open = $this->departureAt($tour, $day->setTime(15, 0));

        $component = Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->call('selectDate', $day->format('Y-m-d'));

        $slots = $component->instance()->timeSlots();

        $this->assertSame([$full->id, $low->id, $open->id], array_column($slots, 'id'));
        $this->assertSame(['08:00', '11:00', '15:00'], array_column($slots, 'label'));
        $this->assertSame([0, 3, 20], array_column($slots, 'remaining'));
        $this->assertSame([false, true, false], array_column($slots, 'low'));
        $this->assertSame([true, false, false], array_column($slots, 'full'));

        $component
            ->assertSet('departureId', $low->id)
            ->assertSee('Quedan 3 lugares')
            ->assertSee('Sin lugares')
            ->assertSeeHtml('aria-disabled="true"')
            ->call('selectDeparture', $open->id)
            ->assertSet('departureId', $open->id)
            ->call('selectDeparture', $full->id)
            ->assertSet('departureId', $low->id);
    }

    public function test_add_to_cart_opens_the_confirmation_modal_without_redirecting(): void
    {
        $tour = $this->tour();
        $departure = $this->seededDeparture($tour);
        $adult = $this->adult($tour);

        $component = Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->set('date', $this->dateKey($tour, $departure))
            ->set('departureId', $departure->id)
            ->set('quantities', [$adult->id => 2])
            ->call('addToCart')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSet('showAddedModal', true)
            ->assertDispatched('cart-updated')
            ->assertSee('Agregado al carrito')
            ->assertSee('Isla Mujeres en catamarán')
            ->assertSee('3,000.00 MXN')
            ->assertSee('Ver carrito')
            ->assertSee('Seguir explorando')
            ->assertSeeHtml('role="dialog"')
            ->assertSeeHtml('aria-modal="true"')
            ->assertSeeHtml('aria-labelledby="booking-added-title"');

        $added = $component->get('addedBooking');

        $this->assertSame(300000, $added['subtotal']);
        $this->assertSame('MXN', $added['currency']);
        $this->assertSame([['name' => 'Adulto (12+)', 'quantity' => 2, 'subtotal' => 300000]], $added['participants']);

        $cart = app(Cart::class);

        $this->assertSame(1, $cart->count());
        $this->assertSame(300000, $cart->summary()['total']);
    }

    public function test_validation_errors_keep_the_confirmation_modal_closed(): void
    {
        $tour = $this->tour();
        $tour->update(['min_people' => 2]);
        $departure = $this->seededDeparture($tour);
        $adult = $this->adult($tour);

        Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->set('date', $this->dateKey($tour, $departure))
            ->set('departureId', $departure->id)
            ->set('quantities', [$adult->id => 1])
            ->call('addToCart')
            ->assertHasErrors(['booking'])
            ->assertSet('showAddedModal', false)
            ->assertDontSeeHtml('role="dialog"')
            ->assertSee('La reserva debe ser para al menos 2 personas.');
    }

    public function test_continue_exploring_closes_the_modal_and_resets_the_widget(): void
    {
        $tour = $this->tour();
        $departure = $this->seededDeparture($tour);
        $adult = $this->adult($tour);

        $component = Livewire::test(BookingWidget::class, ['tour' => $tour]);
        $emptyQuantities = $component->instance()->categories()
            ->mapWithKeys(fn (ParticipantCategory $category) => [$category->id => 0])
            ->all();

        $component
            ->set('quantities', [$adult->id => 2])
            ->call('addToCart')
            ->assertSet('showAddedModal', true)
            ->call('continueExploring')
            ->assertSet('showAddedModal', false)
            ->assertSet('addedBooking', [])
            ->assertSet('quantities', $emptyQuantities)
            ->assertSet('date', $this->dateKey($tour, $departure))
            ->assertDontSeeHtml('role="dialog"');

        $this->assertSame(1, app(Cart::class)->count());
    }

    public function test_calendar_markup_has_localized_day_labels_in_spanish_and_english(): void
    {
        $tour = $this->tour();
        $tour->departures()->delete();
        $day = CarbonImmutable::now($tour->timezone)->addDays(3)->startOfDay();
        $this->departureAt($tour, $day->setTime(10, 0));

        Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->assertSeeHtml('role="grid"')
            ->assertSeeHtml('aria-label="Calendario de fechas disponibles"')
            ->assertSeeHtml('aria-label="Mes anterior"')
            ->assertSeeHtml('aria-label="Mes siguiente"')
            ->assertSee($day->locale('es')->isoFormat('dddd, LL'));

        $this->app->setLocale('en');

        Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->assertSeeHtml('role="grid"')
            ->assertSeeHtml('aria-label="Available dates calendar"')
            ->assertSeeHtml('aria-label="Previous month"')
            ->assertSeeHtml('aria-label="Next month"')
            ->assertSee($day->locale('en')->isoFormat('dddd, LL'));
    }

    public function test_booking_requires_at_least_the_configured_minimum_people(): void
    {
        $tour = $this->tour();
        $tour->update(['min_people' => 2]);
        $departure = $this->seededDeparture($tour);
        $adult = $this->adult($tour);

        Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->set('date', $this->dateKey($tour, $departure))
            ->set('departureId', $departure->id)
            ->set('quantities', [$adult->id => 1])
            ->call('addToCart')
            ->assertHasErrors(['booking'])
            ->assertSee('La reserva debe ser para al menos 2 personas.');
    }

    public function test_booking_rejects_more_than_the_configured_maximum_people(): void
    {
        $tour = $this->tour();
        $departure = $this->seededDeparture($tour);
        $adult = $this->adult($tour);

        Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->set('date', $this->dateKey($tour, $departure))
            ->set('departureId', $departure->id)
            ->set('quantities', [$adult->id => 11])
            ->call('addToCart')
            ->assertHasErrors(['booking'])
            ->assertSee('La reserva admite como máximo 10 personas.');
    }

    public function test_booking_requires_at_least_one_adult(): void
    {
        $tour = $this->tour();
        $departure = $this->seededDeparture($tour);
        $child = $tour->categories()->where('position', 1)->firstOrFail();

        Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->set('date', $this->dateKey($tour, $departure))
            ->set('departureId', $departure->id)
            ->set('quantities', [$child->id => 1])
            ->call('addToCart')
            ->assertHasErrors(['booking'])
            ->assertSee('Debes incluir al menos un adulto.');
    }

    public function test_booking_rejects_more_people_than_the_remaining_capacity(): void
    {
        $tour = $this->tour();
        $departure = $this->seededDeparture($tour);
        $departure->update(['capacity' => 1]);
        $adult = $this->adult($tour);

        Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->set('date', $this->dateKey($tour, $departure))
            ->set('departureId', $departure->id)
            ->set('quantities', [$adult->id => 2])
            ->call('addToCart')
            ->assertHasErrors(['booking'])
            ->assertSee('No hay cupo suficiente para la cantidad seleccionada.');
    }

    private function tour(): Tour
    {
        return Tour::query()->where('slug', 'isla-mujeres-catamaran')->firstOrFail();
    }

    private function seededDeparture(Tour $tour): Departure
    {
        return $tour->departures()
            ->where('estado_codigo', 'abierta')
            ->where('starts_at', '>', now()->addHours($tour->booking_cutoff_hours))
            ->orderBy('starts_at')
            ->firstOrFail();
    }

    private function departureAt(
        Tour $tour,
        CarbonInterface $startsAt,
        int $capacity = 20,
        string $state = 'abierta'
    ): Departure {
        return $tour->departures()->create([
            'starts_at' => $startsAt->copy()->utc(),
            'capacity' => $capacity,
            'estado_codigo' => $state,
        ]);
    }

    private function dateKey(Tour $tour, Departure $departure): string
    {
        return $departure->starts_at->copy()->setTimezone($tour->timezone)->format('Y-m-d');
    }

    private function adult(Tour $tour): ParticipantCategory
    {
        return $tour->categories()->where('is_reference_from', true)->firstOrFail();
    }
}

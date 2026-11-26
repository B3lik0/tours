<?php

namespace Tests\Feature\Site;

use App\Livewire\BookingWidget;
use App\Models\Departure;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\Cart;
use App\Services\Format;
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

    public function test_widget_shows_eligible_dates_capacity_and_live_total(): void
    {
        $tour = $this->tour();
        $departure = $this->departure($tour);
        $adult = $this->adult($tour);

        $component = Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->set('date', $this->dateKey($tour, $departure))
            ->set('departureId', $departure->id)
            ->assertSee('Reserva tu lugar')
            ->assertSee('Lugares disponibles: 20')
            ->assertSee('1,500.00 MXN')
            ->assertSee(Format::date($departure->starts_at, $tour->timezone))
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

    public function test_add_to_cart_stores_the_server_resolved_line_and_redirects(): void
    {
        $tour = $this->tour();
        $departure = $this->departure($tour);
        $adult = $this->adult($tour);

        Livewire::test(BookingWidget::class, ['tour' => $tour])
            ->set('date', $this->dateKey($tour, $departure))
            ->set('departureId', $departure->id)
            ->set('quantities', [$adult->id => 2])
            ->call('addToCart')
            ->assertHasNoErrors()
            ->assertRedirect(route('cart', ['locale' => 'es']));

        $cart = app(Cart::class);

        $this->assertSame(1, $cart->count());
        $this->assertSame(300000, $cart->summary()['total']);

        $this->get(route('cart', ['locale' => 'es']))
            ->assertOk()
            ->assertSee('La reserva se agregó al carrito.');
    }

    public function test_booking_requires_at_least_the_configured_minimum_people(): void
    {
        $tour = $this->tour();
        $tour->update(['min_people' => 2]);
        $departure = $this->departure($tour);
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
        $departure = $this->departure($tour);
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
        $departure = $this->departure($tour);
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
        $departure = $this->departure($tour);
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

    private function departure(Tour $tour): Departure
    {
        return $tour->departures()
            ->where('estado_codigo', 'abierta')
            ->where('starts_at', '>', now()->addHours($tour->booking_cutoff_hours))
            ->orderBy('starts_at')
            ->firstOrFail();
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

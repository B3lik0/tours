<?php

namespace Tests\Feature\Site;

use App\Livewire\CartPage;
use App\Models\CategoryPrice;
use App\Models\Departure;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CartPageTest extends TestCase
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

    public function test_cart_page_shows_the_summary_and_server_total(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        app(Cart::class)->add($departure->id, [$adult->id => 2]);

        Livewire::test(CartPage::class)
            ->assertSee('Isla Mujeres en catamarán')
            ->assertSee('Adulto (12+)')
            ->assertSee('3,000.00 MXN')
            ->assertSee('Pagar')
            ->assertSee(route('checkout', ['locale' => 'es']));
    }

    public function test_cart_page_edits_and_removes_lines(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        app(Cart::class)->add($departure->id, [$adult->id => 2]);

        Livewire::test(CartPage::class)
            ->call('increment', $departure->id, $adult->id)
            ->assertSee('4,500.00 MXN');

        Livewire::test(CartPage::class)
            ->call('decrement', $departure->id, $adult->id)
            ->assertSee('1,500.00 MXN');

        Livewire::test(CartPage::class)
            ->call('remove', $departure->id)
            ->assertSee('Tu carrito está vacío');
    }

    public function test_cart_page_shows_the_price_changed_notice(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        app(Cart::class)->add($departure->id, [$adult->id => 1]);

        CategoryPrice::query()
            ->where('participant_category_id', $adult->id)
            ->where('moneda_codigo', 'MXN')
            ->update(['base_price' => 151000]);

        Livewire::test(CartPage::class)
            ->assertSee('Los precios cambiaron')
            ->assertSee('1,500.00 MXN')
            ->assertSee('1,510.00 MXN')
            ->assertSee('El precio de Adulto (12+) cambió');
    }

    public function test_cart_page_dispatches_the_cart_updated_event_after_editing_and_clearing(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        app(Cart::class)->add($departure->id, [$adult->id => 1]);

        Livewire::test(CartPage::class)
            ->call('increment', $departure->id, $adult->id)
            ->assertDispatched('cart-updated');

        Livewire::test(CartPage::class)
            ->call('remove', $departure->id)
            ->assertDispatched('cart-updated');

        app(Cart::class)->add($departure->id, [$adult->id => 1]);

        Livewire::test(CartPage::class)
            ->call('clear')
            ->assertDispatched('cart-updated');
    }

    public function test_cart_page_blocks_payment_when_capacity_is_gone(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        app(Cart::class)->add($departure->id, [$adult->id => 2]);
        $departure->update(['capacity' => 1]);

        Livewire::test(CartPage::class)
            ->assertSee('No hay cupo suficiente para esta reserva.')
            ->assertSee('Pagar')
            ->assertDontSee(route('checkout', ['locale' => 'es']));

        $departure->update(['capacity' => 20, 'estado_codigo' => 'cerrada']);

        Livewire::test(CartPage::class)
            ->assertSee('Esta salida está cerrada o ya pasó el plazo de reserva.')
            ->assertDontSee(route('checkout', ['locale' => 'es']));
    }

    public function test_currency_switch_recalculates_the_cart_from_database_prices(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        app(Cart::class)->add($departure->id, [$adult->id => 1]);

        $this->get('/es/cart')->assertOk()->assertSee('1,500.00 MXN');

        $this->from('/es/cart')
            ->get('/es/currency/USD')
            ->assertRedirect('/es/cart');

        $this->get('/es/cart')
            ->assertOk()
            ->assertSee('85.00 USD');
    }

    public function test_checkout_requires_a_cart_to_render(): void
    {
        $this->get('/es/checkout')
            ->assertRedirect(route('cart', ['locale' => 'es']));
    }

    public function test_cart_page_shows_the_added_flash_message(): void
    {
        $this->withSession(['currency' => 'MXN', 'cart_added' => true])
            ->get('/es/cart')
            ->assertOk()
            ->assertSee('La reserva se agregó al carrito.');
    }

    private function departure(): Departure
    {
        $tour = Tour::query()->where('slug', 'isla-mujeres-catamaran')->firstOrFail();

        return $tour->departures()
            ->where('starts_at', '>', now()->addHours($tour->booking_cutoff_hours))
            ->whereDoesntHave('prices')
            ->orderBy('starts_at')
            ->firstOrFail();
    }

    private function adult(Tour $tour): ParticipantCategory
    {
        return $tour->categories()->where('is_reference_from', true)->firstOrFail();
    }
}

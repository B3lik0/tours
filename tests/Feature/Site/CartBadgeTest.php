<?php

namespace Tests\Feature\Site;

use App\Livewire\CartBadge;
use App\Models\Departure;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CartBadgeTest extends TestCase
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

    public function test_badge_renders_the_current_cart_count(): void
    {
        Livewire::test(CartBadge::class)
            ->assertSee('0 reservas')
            ->assertSeeHtml('aria-hidden="true">0</span>');
    }

    public function test_badge_refreshes_after_the_cart_updated_event_and_after_removal(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        $badge = Livewire::test(CartBadge::class);

        app(Cart::class)->add($departure->id, [$adult->id => 2]);

        $badge->dispatch('cart-updated')
            ->assertSee('1 reserva')
            ->assertSeeHtml('aria-hidden="true">1</span>');

        app(Cart::class)->remove($departure->id);

        $badge->dispatch('cart-updated')
            ->assertSee('0 reservas')
            ->assertSeeHtml('aria-hidden="true">0</span>');
    }

    public function test_layout_renders_the_live_badge_with_the_session_count(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        app(Cart::class)->add($departure->id, [$adult->id => 2]);

        $this->get(route('tour', ['locale' => 'es', 'slug' => $departure->tour->slug]))
            ->assertOk()
            ->assertSee('1 reserva');
    }

    private function departure(): Departure
    {
        return Tour::query()
            ->where('slug', 'isla-mujeres-catamaran')
            ->firstOrFail()
            ->departures()
            ->where('starts_at', '>', now())
            ->whereDoesntHave('prices')
            ->orderBy('starts_at')
            ->firstOrFail();
    }

    private function adult(Tour $tour): ParticipantCategory
    {
        return $tour->categories()->where('is_reference_from', true)->firstOrFail();
    }
}

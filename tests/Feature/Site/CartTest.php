<?php

namespace Tests\Feature\Site;

use App\Models\CategoryPrice;
use App\Models\Departure;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        session(['currency' => 'MXN']);
    }

    public function test_add_edit_remove_and_clear(): void
    {
        $cart = $this->cart();
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $child = $this->child($departure->tour);

        $cart->add($departure->id, [$adult->id => 2]);

        $summary = $cart->summary();
        $this->assertSame(1, $summary['count']);
        $this->assertSame(300000, $summary['total']);
        $this->assertSame(2, $summary['lines'][0]['participants'][0]['quantity']);

        $cart->update($departure->id, [$adult->id => 1, $child->id => 1]);

        $summary = $cart->summary();
        $this->assertSame(240000, $summary['total']);
        $this->assertCount(2, $summary['lines'][0]['participants']);

        $cart->remove($departure->id);
        $this->assertSame(0, $cart->count());
        $this->assertSame(0, $cart->summary()['total']);

        $cart->add($departure->id, [$adult->id => 1]);
        $this->assertSame(1, $cart->count());

        $cart->clear();
        $this->assertSame(0, $cart->count());
    }

    public function test_duplicate_selection_merges_into_a_single_line(): void
    {
        $cart = $this->cart();
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        $cart->add($departure->id, [$adult->id => 1]);
        $cart->add($departure->id, [$adult->id => 2]);

        $summary = $cart->summary();

        $this->assertSame(1, $summary['count']);
        $this->assertSame(3, $summary['lines'][0]['participants'][0]['quantity']);
        $this->assertSame(450000, $summary['total']);
    }

    public function test_totals_are_recomputed_from_the_database_and_ignore_tampered_session_prices(): void
    {
        $cart = $this->cart();
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        $cart->add($departure->id, [$adult->id => 1]);

        $lines = session('cart.lines');
        $lines[0]['seen_unit_prices'][(string) $adult->id] = 1;
        $lines[0]['unit_price'] = 1;
        $lines[0]['subtotal'] = 1;
        session()->put('cart.lines', $lines);

        $summary = $cart->summary();

        $this->assertSame(150000, $summary['total']);
        $this->assertSame(150000, $summary['lines'][0]['participants'][0]['unit_price']);
    }

    public function test_currency_change_recalculates_totals_from_the_database(): void
    {
        $cart = $this->cart();
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        $cart->add($departure->id, [$adult->id => 1]);
        $this->assertSame(150000, $cart->summary()['total']);

        session(['currency' => 'USD']);

        $summary = $cart->summary();

        $this->assertSame('USD', $summary['currency']);
        $this->assertSame(8500, $summary['total']);
        $this->assertSame(8500, $summary['lines'][0]['participants'][0]['unit_price']);
        $this->assertSame('USD', session('cart.lines')[0]['currency']);
        $this->assertSame(8500, (int) session('cart.lines')[0]['seen_unit_prices'][(string) $adult->id]);
    }

    public function test_price_change_is_detected_against_the_seen_price(): void
    {
        $cart = $this->cart();
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        $cart->add($departure->id, [$adult->id => 1]);

        CategoryPrice::query()
            ->where('participant_category_id', $adult->id)
            ->where('moneda_codigo', 'MXN')
            ->update(['base_price' => 151000]);

        $summary = $cart->summary();
        $participant = $summary['lines'][0]['participants'][0];

        $this->assertTrue($summary['price_changed']);
        $this->assertTrue($participant['changed']);
        $this->assertSame(150000, $participant['seen_price']);
        $this->assertSame(151000, $participant['unit_price']);
        $this->assertSame(151000, $summary['total']);
    }

    public function test_switching_currency_does_not_report_a_price_change(): void
    {
        $cart = $this->cart();
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        $cart->add($departure->id, [$adult->id => 1]);
        session(['currency' => 'USD']);

        $summary = $cart->summary();

        $this->assertFalse($summary['price_changed']);
    }

    private function cart(): Cart
    {
        return app(Cart::class);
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

    private function child(Tour $tour): ParticipantCategory
    {
        return $tour->categories()->where('position', 1)->firstOrFail();
    }
}

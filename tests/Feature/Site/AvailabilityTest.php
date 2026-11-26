<?php

namespace Tests\Feature\Site;

use App\Models\CapacityHold;
use App\Models\Departure;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\Availability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Site\Concerns\CreatesOrders;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use CreatesOrders;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_confirmed_order_lines_reduce_remaining_capacity(): void
    {
        $departure = $this->departure();
        $this->assertSame(20, Availability::remaining($departure));

        $order = $this->createOrder();
        $item = $this->createOrderItem($order, $departure);
        $this->createLine($item, $this->adult($departure->tour), 3);

        $this->assertSame(17, Availability::remaining($departure));
    }

    public function test_active_holds_reduce_capacity_and_expired_holds_do_not(): void
    {
        $departure = $this->departure();
        $order = $this->createOrder();

        CapacityHold::create([
            'departure_id' => $departure->id,
            'order_id' => $order->id,
            'people' => 2,
            'expires_at' => now()->addMinutes(35),
        ]);

        CapacityHold::create([
            'departure_id' => $departure->id,
            'order_id' => $order->id,
            'people' => 5,
            'expires_at' => now()->subMinute(),
        ]);

        $this->assertSame(18, Availability::remaining($departure));
    }

    public function test_categories_that_do_not_occupy_capacity_are_not_counted(): void
    {
        $departure = $this->departure();
        $tour = $departure->tour;

        $category = ParticipantCategory::create([
            'tour_id' => $tour->id,
            'age_from' => 0,
            'age_to' => 2,
            'is_national' => false,
            'occupies_capacity' => false,
            'is_reference_from' => false,
            'position' => 9,
            'active' => true,
        ]);

        $order = $this->createOrder();
        $item = $this->createOrderItem($order, $departure);
        $this->createLine($item, $this->adult($tour), 1);
        $this->createLine($item, $category, 4);

        $this->assertSame(19, Availability::remaining($departure));
    }

    private function departure(): Departure
    {
        return Tour::query()
            ->where('slug', 'isla-mujeres-catamaran')
            ->firstOrFail()
            ->departures()
            ->orderBy('starts_at')
            ->firstOrFail();
    }

    private function adult(Tour $tour): ParticipantCategory
    {
        return $tour->categories()->where('is_reference_from', true)->firstOrFail();
    }
}

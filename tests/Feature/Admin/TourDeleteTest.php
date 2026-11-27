<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Tours\Pages\EditTour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\Feature\Site\Concerns\CreatesOrders;
use Tests\TestCase;

class TourDeleteTest extends TestCase
{
    use AdminTestHelpers;
    use CreatesOrders;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_a_tour_with_bookings_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $tour = $this->tour('chichen-itza-clasico');
        $departure = $tour->departures()->orderBy('starts_at')->firstOrFail();

        $order = $this->createOrder();
        $this->createOrderItem($order, $departure);

        Livewire::actingAs($admin)
            ->test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->callAction('delete');

        $this->assertModelExists($tour);
    }

    public function test_a_tour_without_bookings_can_be_deleted(): void
    {
        $admin = $this->admin();
        $tour = $this->tour('chichen-itza-clasico');

        Livewire::actingAs($admin)
            ->test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->callAction('delete');

        $this->assertModelMissing($tour);
    }
}

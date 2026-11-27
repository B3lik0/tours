<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\RelationManagers\DeparturesRelationManager;
use App\Models\Departure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class BatchDeparturesTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_batch_generation_is_idempotent_and_converts_to_utc(): void
    {
        $staff = $this->staff();
        $tour = $this->tour('chichen-itza-clasico');

        $before = $tour->departures()->count();

        $data = [
            'from_date' => '2027-03-01',
            'to_date' => '2027-03-07',
            'weekdays' => [1, 2, 3, 4, 5, 6, 7],
            'times' => ['05:00'],
            'capacity' => 12,
        ];

        $component = Livewire::actingAs($staff)
            ->test(DeparturesRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ]);

        $component->callTableAction('generateBatch', data: $data);

        $afterFirstRun = $tour->departures()->count();
        $this->assertSame($before + 7, $afterFirstRun);

        $component->callTableAction('generateBatch', data: $data);

        $this->assertSame($afterFirstRun, $tour->departures()->count());

        $expected = Departure::query()
            ->where('tour_id', $tour->id)
            ->where('starts_at', '2027-03-01 10:00:00')
            ->first();

        $this->assertNotNull($expected);
        $this->assertSame(12, $expected->capacity);
    }

    public function test_batch_generation_skips_dates_outside_the_selected_weekdays(): void
    {
        $staff = $this->staff();
        $tour = $this->tour('chichen-itza-clasico');

        $before = $tour->departures()->count();

        Livewire::actingAs($staff)
            ->test(DeparturesRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ])
            ->callTableAction('generateBatch', data: [
                'from_date' => '2027-04-05',
                'to_date' => '2027-04-11',
                'weekdays' => [3],
                'times' => ['08:00'],
                'capacity' => 10,
            ]);

        $this->assertSame($before + 1, $tour->departures()->count());

        $this->assertTrue(Departure::query()
            ->where('tour_id', $tour->id)
            ->where('starts_at', '2027-04-07 13:00:00')
            ->exists());
    }
}

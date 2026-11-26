<?php

namespace Tests\Feature;

use App\Models\CategoryPrice;
use App\Models\Departure;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoToursSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_the_expected_demo_data(): void
    {
        $this->seed();

        $this->assertSame(3, Tour::count());
        $this->assertSame(15, ParticipantCategory::count());
        $this->assertSame(30, CategoryPrice::count());
        $this->assertSame(84, Departure::count());
        $this->assertSame(2, Tour::where('is_featured', true)->count());

        foreach (Tour::with(['categories.prices', 'departures'])->get() as $tour) {
            $this->assertCount(5, $tour->categories);
            $this->assertCount(28, $tour->departures);

            foreach ($tour->categories as $category) {
                $this->assertCount(2, $category->prices);
                $this->assertSame(
                    ['MXN', 'USD'],
                    $category->prices->pluck('moneda_codigo')->sort()->values()->all()
                );
            }

            $this->assertSame(1, $tour->media()->count());
            $this->assertSame(1, $tour->warnings()->count());
            $this->assertSame(2, $tour->idiomas()->count());
        }

        $this->assertSame(0, Departure::where('starts_at', '<=', now())->count());
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed();

        $counts = [
            'tour' => Tour::count(),
            'participant_category' => ParticipantCategory::count(),
            'category_price' => CategoryPrice::count(),
            'departure' => Departure::count(),
        ];

        $this->seed();

        $this->assertSame($counts['tour'], Tour::count());
        $this->assertSame($counts['participant_category'], ParticipantCategory::count());
        $this->assertSame($counts['category_price'], CategoryPrice::count());
        $this->assertSame($counts['departure'], Departure::count());
    }
}

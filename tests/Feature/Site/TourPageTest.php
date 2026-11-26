<?php

namespace Tests\Feature\Site;

use App\Models\Tour;
use App\Models\TourTraduccion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TourPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_tour_page_shows_the_english_content(): void
    {
        $response = $this->get('/en/tours/isla-mujeres-catamaran');

        $response->assertOk()
            ->assertSee('Isla Mujeres Catamaran')
            ->assertSee('Catamaran departure from Cancún to Isla Mujeres.')
            ->assertSee('What is included')
            ->assertSee('Catamaran transport, snorkel gear, buffet and soft drinks.')
            ->assertSee('What is not included')
            ->assertSee('Marina V Marina, km 5.5 Hotel Zone, Cancún.')
            ->assertSee('Arrive 30 minutes before departure with your ID and booking confirmation.')
            ->assertSee('National rates require presenting official photo ID (INE or passport) at boarding.')
            ->assertSee('Free cancellation up to 24 hours before the departure starts.')
            ->assertSee('The price includes all taxes and fees.')
            ->assertSee('8 hours')
            ->assertSee('Catamaran sailing off the coast of Isla Mujeres')
            ->assertSee('1,500.00 MXN');
    }

    public function test_tour_page_shows_the_spanish_content(): void
    {
        $this->get('/es/tours/isla-mujeres-catamaran')
            ->assertOk()
            ->assertSee('Isla Mujeres en catamarán')
            ->assertSee('Qué incluye')
            ->assertSee('Política de cancelación')
            ->assertSee('1,500.00 MXN');
    }

    public function test_missing_translation_fields_fall_back_to_the_other_language(): void
    {
        $tour = Tour::query()->where('slug', 'isla-mujeres-catamaran')->firstOrFail();

        TourTraduccion::query()
            ->where('tour_id', $tour->id)
            ->where('idioma_codigo', 'en')
            ->update(['summary' => null, 'meeting_point' => null]);

        $this->get('/en/tours/isla-mujeres-catamaran')
            ->assertOk()
            ->assertSee('Navega al Caribe mexicano con snorkel, playa y comida a bordo.')
            ->assertSee('Marina V Marina, km 5.5 de la Zona Hotelera, Cancún.');
    }

    public function test_unpublished_tours_return_not_found(): void
    {
        Tour::query()->where('slug', 'chichen-itza-clasico')->update(['estado_codigo' => 'borrador']);

        $this->get('/es/tours/chichen-itza-clasico')->assertNotFound();
        $this->get('/en/tours/chichen-itza-clasico')->assertNotFound();
    }

    public function test_unknown_tour_slug_returns_not_found(): void
    {
        $this->get('/es/tours/does-not-exist')->assertNotFound();
    }
}

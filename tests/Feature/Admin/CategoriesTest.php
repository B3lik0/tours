<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\RelationManagers\CategoriesRelationManager;
use App\Models\AuditLog;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class CategoriesTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_the_default_categories_template_is_available_for_an_empty_tour(): void
    {
        $staff = $this->staff();
        $tour = $this->emptyTour();

        $component = Livewire::actingAs($staff)
            ->test(CategoriesRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ]);

        $component->callTableAction('defaultCategories');

        $this->assertSame(5, $tour->categories()->count());
        $this->assertDatabaseHas('participant_category_traduccion', [
            'idioma_codigo' => 'es',
            'name' => 'Adulto (12+)',
        ]);
        $this->assertTrue($tour->categories()->where('is_reference_from', true)->exists());

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'category.defaults.created')
                ->where('entity_id', $tour->id)
                ->exists()
        );
    }

    public function test_staff_can_create_edit_and_delete_a_category_without_touching_prices(): void
    {
        $staff = $this->staff();
        $tour = $this->emptyTour();

        $component = Livewire::actingAs($staff)
            ->test(CategoriesRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ]);

        $component->callTableAction('create', data: [
            'name_es' => 'Joven',
            'name_en' => 'Youth',
            'age_from' => 12,
            'age_to' => 17,
            'is_national' => false,
            'occupies_capacity' => true,
            'is_reference_from' => false,
            'active' => true,
            'position' => 0,
        ]);

        $category = $tour->categories()->where('position', 0)->first();

        $this->assertNotNull($category);
        $this->assertSame('Joven', $category->translation('es')?->name);
        $this->assertSame(0, $category->prices()->count());

        $component->callTableAction('edit', $category, data: [
            'name_es' => 'Jóvenes',
            'age_to' => 18,
        ]);

        $this->assertSame(18, $category->fresh()->age_to);

        $component->callTableAction('delete', $category);

        $this->assertModelMissing($category);
        $this->assertSame(0, ParticipantCategory::query()->where('tour_id', $tour->id)->count());
    }

    private function emptyTour(): Tour
    {
        return Tour::create([
            'slug' => 'tour-sin-categorias-'.uniqid(),
            'estado_codigo' => 'borrador',
            'duration_minutes' => 60,
            'timezone' => 'America/Cancun',
            'booking_cutoff_hours' => 24,
            'cancellation_hours' => 24,
            'min_people' => 1,
            'max_people' => 10,
            'requires_adult' => true,
        ]);
    }
}

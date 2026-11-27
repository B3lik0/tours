<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\RelationManagers\WarningsRelationManager;
use App\Models\AuditLog;
use App\Models\TourWarningTraduccion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class WarningsTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_staff_can_create_edit_and_delete_a_warning(): void
    {
        $staff = $this->staff();
        $tour = $this->tour();

        $component = Livewire::actingAs($staff)
            ->test(WarningsRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ]);

        $component->callTableAction('create', data: [
            'tipo_advertencia_codigo' => 'general',
            'text_es' => 'Lleva identificación oficial.',
            'text_en' => 'Bring official identification.',
            'amount' => 12.50,
            'moneda_codigo' => 'MXN',
            'requires_acceptance' => true,
            'position' => 7,
        ]);

        $warning = $tour->warnings()->where('position', 7)->first();

        $this->assertNotNull($warning);
        $this->assertSame(1250, $warning->amount);
        $this->assertTrue($warning->requires_acceptance);

        $this->assertDatabaseHas('tour_warning_traduccion', [
            'tour_warning_id' => $warning->id,
            'idioma_codigo' => 'es',
            'text' => 'Lleva identificación oficial.',
        ]);

        $this->assertDatabaseHas('audit_log', [
            'action' => 'warning.created',
            'entity_type' => 'tour_warning',
            'entity_id' => $warning->id,
        ]);

        $component->callTableAction('edit', $warning, data: [
            'text_es' => 'Lleva identificación oficial y comprobante.',
        ]);

        $this->assertSame(
            'Lleva identificación oficial y comprobante.',
            TourWarningTraduccion::query()
                ->where('tour_warning_id', $warning->id)
                ->where('idioma_codigo', 'es')
                ->value('text'),
        );

        $component->callTableAction('delete', $warning);

        $this->assertDatabaseMissing('tour_warning', ['id' => $warning->id]);
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'warning.deleted')
                ->where('entity_id', $warning->id)
                ->exists()
        );
    }
}

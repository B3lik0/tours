<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Tours\Pages\EditTour;
use App\Models\AuditLog;
use App\Models\CategoryPrice;
use App\Models\Tour;
use App\Services\Admin\TourPublisher;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class TourEditTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_staff_can_edit_the_translated_content(): void
    {
        $staff = $this->staff();
        $tour = $this->tour();

        Livewire::actingAs($staff)
            ->test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->fillForm([
                'translations' => [
                    'es' => ['name' => 'Nombre editado por staff'],
                    'en' => ['name' => 'Name edited by staff'],
                ],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tour_traduccion', [
            'tour_id' => $tour->id,
            'idioma_codigo' => 'es',
            'name' => 'Nombre editado por staff',
        ]);

        $this->get('/es/tours/chichen-itza-clasico')
            ->assertOk()
            ->assertSee('Nombre editado por staff');
    }

    public function test_staff_cannot_publish_a_tour(): void
    {
        $staff = $this->staff();
        $tour = $this->tour();
        $tour->update(['estado_codigo' => 'borrador']);

        Livewire::actingAs($staff)
            ->test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->fillForm(['estado_codigo' => 'publicado'])
            ->call('save')
            ->assertHasErrors(['data.estado_codigo']);

        $this->assertSame('borrador', $tour->fresh()->estado_codigo);
        $this->assertFalse(Gate::forUser($staff)->allows('publish', $tour));
    }

    public function test_staff_cannot_archive_a_tour(): void
    {
        $staff = $this->staff();
        $tour = $this->tour();

        Livewire::actingAs($staff)
            ->test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->fillForm(['estado_codigo' => 'archivado'])
            ->call('save')
            ->assertHasErrors(['data.estado_codigo']);

        $this->assertSame('publicado', $tour->fresh()->estado_codigo);
    }

    public function test_staff_cannot_change_the_featured_flag(): void
    {
        $staff = $this->staff();
        $tour = $this->tour();

        Livewire::actingAs($staff)
            ->test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->fillForm(['is_featured' => true, 'featured_order' => 1])
            ->call('save');

        $this->assertFalse($tour->fresh()->is_featured);
        $this->assertFalse(Gate::forUser($staff)->allows('updateFeatured', $tour));

        try {
            $tour->update(['is_featured' => true, 'featured_order' => 1]);
            $this->fail('Staff should not update the featured flag.');
        } catch (AuthorizationException) {
            // Server-side model guard.
        }

        $this->assertFalse($tour->fresh()->is_featured);
    }

    public function test_admin_can_change_the_featured_flag(): void
    {
        $admin = $this->admin();
        $tour = $this->tour();

        Livewire::actingAs($admin)
            ->test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->fillForm(['is_featured' => true, 'featured_order' => 2])
            ->call('save')
            ->assertHasNoErrors();

        $tour->refresh();

        $this->assertTrue($tour->is_featured);
        $this->assertSame(2, $tour->featured_order);
    }

    public function test_publishing_is_blocked_when_the_tour_lacks_both_currency_prices(): void
    {
        $this->assertPublishBlocked(function (Tour $tour): void {
            CategoryPrice::query()
                ->whereIn('participant_category_id', $tour->categories()->pluck('id'))
                ->where('moneda_codigo', 'USD')
                ->delete();
        }, 'admin.publish.missing_prices');
    }

    public function test_publishing_is_blocked_without_an_image(): void
    {
        $this->assertPublishBlocked(fn (Tour $tour) => $tour->media()->delete(), 'admin.publish.missing_image');
    }

    public function test_publishing_is_blocked_without_a_future_departure(): void
    {
        $this->assertPublishBlocked(fn (Tour $tour) => $tour->departures()->delete(), 'admin.publish.missing_departure');
    }

    public function test_admin_can_publish_when_every_avl8_requirement_is_met(): void
    {
        $admin = $this->admin();
        $tour = $this->tour();
        $tour->update(['estado_codigo' => 'borrador']);

        Livewire::actingAs($admin)
            ->test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->fillForm(['estado_codigo' => 'publicado'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('publicado', $tour->fresh()->estado_codigo);

        $this->assertDatabaseHas('audit_log', [
            'action' => 'tour.status.updated',
            'entity_type' => 'tour',
            'entity_id' => $tour->id,
        ]);
    }

    public function test_tour_facing_save_writes_an_audit_log(): void
    {
        $admin = $this->admin();
        $tour = $this->tour();

        Livewire::actingAs($admin)
            ->test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->fillForm(['duration_minutes' => 500])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(500, $tour->fresh()->duration_minutes);
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'tour.updated')
                ->where('entity_type', 'tour')
                ->where('entity_id', $tour->id)
                ->exists()
        );
    }

    private function assertPublishBlocked(callable $makeMissing, string $missingKey): void
    {
        $admin = $this->admin();
        $tour = $this->tour();
        $tour->update(['estado_codigo' => 'borrador']);

        $makeMissing($tour);

        Livewire::actingAs($admin)
            ->test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->fillForm(['estado_codigo' => 'publicado'])
            ->call('save')
            ->assertHasErrors(['data.estado_codigo']);

        $this->assertSame('borrador', $tour->fresh()->estado_codigo);

        $this->assertContains(__($missingKey), TourPublisher::missing($tour));
    }
}

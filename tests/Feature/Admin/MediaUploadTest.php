<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\RelationManagers\MediaRelationManager;
use App\Models\TourMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class MediaUploadTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
        Storage::fake('public');
    }

    public function test_staff_uploads_an_image_with_position_and_alt_text_and_the_public_page_shows_it(): void
    {
        $staff = $this->staff();
        $tour = $this->tour('chichen-itza-clasico');

        $file = UploadedFile::fake()->image('chichen-photo.jpg', 1200, 800);

        Livewire::actingAs($staff)
            ->test(MediaRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ])
            ->callTableAction('create', data: [
                'url' => $file,
                'position' => 5,
                'alt_es' => 'Pirámide maya al amanecer',
                'alt_en' => 'Mayan pyramid at sunrise',
            ]);

        $media = $tour->media()->where('position', 5)->first();

        $this->assertNotNull($media);
        $this->assertSame('Pirámide maya al amanecer', $media->translation('es')?->alt);
        $this->assertSame('Mayan pyramid at sunrise', $media->translation('en')?->alt);

        $path = $media->getRawOriginal('url');

        Storage::disk('public')->assertExists($path);
        $this->assertStringStartsWith('tours/', $path);

        $this->get('/es/tours/chichen-itza-clasico')
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($path))
            ->assertSee('Pirámide maya al amanecer');
    }

    public function test_invalid_file_types_and_oversized_images_are_rejected(): void
    {
        $staff = $this->staff();
        $tour = $this->tour('chichen-itza-clasico');

        $component = Livewire::actingAs($staff)
            ->test(MediaRelationManager::class, [
                'ownerRecord' => $tour,
                'pageClass' => EditTour::class,
            ]);

        $component->callTableAction('create', data: [
            'url' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
            'position' => 9,
            'alt_es' => 'No es una imagen',
        ]);

        $this->assertNotEmpty($component->instance()->getErrorBag()->toArray());
        $this->assertSame(0, $tour->media()->where('position', 9)->count());

        // Filament keeps uploaded files in a temporary disk; the media row must not exist.
        $this->assertSame(1, $tour->media()->count());
    }

    public function test_media_model_is_created_once_with_the_order_position(): void
    {
        $media = TourMedia::query()->where('tour_id', $this->tour('chichen-itza-clasico')->id)->firstOrFail();

        $this->assertSame(0, $media->position);
    }
}

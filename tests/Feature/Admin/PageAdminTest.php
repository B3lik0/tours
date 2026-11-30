<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\AuditLog;
use App\Models\Page;
use App\Models\PageTraduccion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class PageAdminTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_guests_are_redirected_and_customers_are_forbidden(): void
    {
        $this->get('/admin/pages')->assertRedirect('/admin/login');
        $this->actingAs($this->customer())->get('/admin/pages')->assertForbidden();
    }

    public function test_staff_can_edit_a_draft_and_the_change_is_audited(): void
    {
        $staff = $this->staff();
        $page = $this->page('terms');

        Livewire::actingAs($staff)
            ->test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'translations' => [
                    'es' => ['title' => 'Términos editados', 'body' => '<p>Cuerpo editado por staff.</p>'],
                    'en' => ['title' => 'Edited terms'],
                ],
                'estado_codigo' => 'borrador',
            ])
            ->call('save')
            ->assertHasNoErrors();

        $page->refresh();

        $this->assertSame($staff->id, $page->updated_by);
        $this->assertSame('Términos editados', $page->translation('es')->title);
        $this->assertSame('<p>Cuerpo editado por staff.</p>', $page->translation('es')->body);

        $this->assertDatabaseHas('audit_log', [
            'actor_id' => $staff->id,
            'action' => 'page.updated',
            'entity_type' => 'page',
            'entity_id' => $page->id,
        ]);

        $this->get('/es/terms')->assertOk()->assertSee(__('site.legal.terms.text'));
    }

    public function test_staff_cannot_publish_a_page(): void
    {
        $staff = $this->staff();
        $page = $this->page('terms');

        Livewire::actingAs($staff)
            ->test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['estado_codigo' => 'publicado'])
            ->call('save')
            ->assertHasErrors(['data.estado_codigo']);

        $this->assertSame('borrador', $page->fresh()->estado_codigo);
        $this->assertFalse(Gate::forUser($staff)->allows('publish', $page));
    }

    public function test_staff_cannot_edit_a_published_page(): void
    {
        $staff = $this->staff();
        $page = $this->page('terms');
        $page->update(['estado_codigo' => 'publicado']);

        $this->actingAs($staff)
            ->get("/admin/pages/{$page->id}/edit")
            ->assertForbidden();

        $this->assertFalse(Gate::forUser($staff)->allows('update', $page->fresh()));
        $this->assertTrue(Gate::forUser($staff)->allows('view', $page->fresh()));
    }

    public function test_admin_can_publish_edit_and_unpublish_a_page(): void
    {
        $admin = $this->admin();
        $page = $this->page('privacy');

        Livewire::actingAs($admin)
            ->test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'estado_codigo' => 'publicado',
                'translations' => ['es' => ['title' => 'Privacidad publicada', 'body' => '<p>Texto publicado</p>']],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $page->refresh();
        $this->assertSame('publicado', $page->estado_codigo);
        $this->assertSame($admin->id, $page->updated_by);
        $this->get('/es/privacy')->assertOk()->assertSee('Texto publicado');

        Livewire::actingAs($admin)
            ->test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['estado_codigo' => 'borrador'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('borrador', $page->fresh()->estado_codigo);
        $this->get('/es/privacy')->assertOk()->assertSee(__('site.legal.privacy.text'));
    }

    public function test_the_saved_body_is_sanitized_even_when_the_form_sends_script_tags(): void
    {
        $admin = $this->admin();
        $page = $this->page('cookies');

        Livewire::actingAs($admin)
            ->test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'translations' => [
                    'es' => [
                        'title' => 'Cookies',
                        'body' => '<p>Contenido válido</p><script>alert("xss")</script><img src="x" onerror="alert(1)"><a href="javascript:alert(1)">bad</a>',
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $body = (string) $page->fresh()->translation('es')->body;

        $this->assertStringContainsString('<p>Contenido válido</p>', $body);
        $this->assertStringNotContainsString('<script', $body);
        $this->assertStringNotContainsString('onerror', $body);
        $this->assertStringNotContainsString('javascript:', $body);
        $this->assertStringNotContainsString('href=', $body);
    }

    public function test_the_audit_snapshot_stores_lengths_and_hashes_instead_of_the_body(): void
    {
        $admin = $this->admin();
        $page = $this->page('terms');
        $secret = 'Texto confidencial '.str_repeat('x', 200);

        Livewire::actingAs($admin)
            ->test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'translations' => ['es' => ['title' => 'Términos', 'body' => '<p>'.$secret.'</p>']],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $audit = AuditLog::query()->where('action', 'page.updated')->latest('id')->firstOrFail();

        $this->assertSame($admin->id, $audit->actor_id);
        $this->assertNotNull($audit->before_snapshot);

        $after = json_decode((string) $audit->after_snapshot, true);

        $this->assertIsArray($after);
        $this->assertGreaterThan(0, $after['translations']['es']['body_length']);
        $this->assertSame(64, strlen($after['translations']['es']['body_hash']));
        $this->assertStringNotContainsString($secret, (string) $audit->after_snapshot);
        $this->assertStringNotContainsString($secret, (string) $audit->before_snapshot);
    }

    public function test_the_page_set_is_fixed_and_legal_pages_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $legal = $this->page('terms');

        $this->assertFalse(PageResource::canCreate());
        $this->assertFalse(PageResource::canDelete($legal));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $legal));

        Livewire::actingAs($admin)
            ->test(EditPage::class, ['record' => $legal->getRouteKey()])
            ->assertActionDoesNotExist('delete');

        Livewire::actingAs($admin)
            ->test(ListPages::class)
            ->assertTableActionDoesNotExist('delete');

        $this->actingAs($admin)
            ->get('/admin/pages')
            ->assertOk()
            ->assertSee('Términos y condiciones')
            ->assertSee('Aviso de privacidad')
            ->assertSee('Política de cancelación y reembolso')
            ->assertSee('Política de cookies')
            ->assertSee('Contacto')
            ->assertSee('Experiencias para recordar');
    }

    public function test_the_preview_shows_drafts_to_the_team_with_noindex(): void
    {
        $staff = $this->staff();
        $page = $this->page('terms');
        PageTraduccion::query()
            ->where('page_id', $page->id)
            ->where('idioma_codigo', 'es')
            ->update([
                'title' => 'Términos en borrador',
                'body' => '<p>Texto de vista previa</p><script>alert("xss")</script>',
            ]);

        $this->get("/admin/pages/{$page->id}/preview")->assertRedirect('/admin/login');

        Livewire::actingAs($staff)
            ->test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertActionExists('preview');

        $this->actingAs($staff)
            ->get("/admin/pages/{$page->id}/preview?locale=es")
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Términos en borrador')
            ->assertSee('Texto de vista previa')
            ->assertDontSee('alert("xss")', false);

        $this->actingAs($this->customer())
            ->get("/admin/pages/{$page->id}/preview")
            ->assertForbidden();
    }

    public function test_staff_can_preview_a_draft_with_fallback_to_the_other_language(): void
    {
        $staff = $this->staff();
        $page = $this->page('privacy');
        $page->translation('es')?->delete();
        $page->translation('en')->update(['title' => 'English privacy', 'body' => '<p>English body</p>']);

        $this->actingAs($staff)
            ->get("/admin/pages/{$page->id}/preview?locale=es")
            ->assertOk()
            ->assertSee('English privacy')
            ->assertSee('English body');
    }

    private function page(string $slug): Page
    {
        return Page::query()->where('slug', $slug)->firstOrFail();
    }
}

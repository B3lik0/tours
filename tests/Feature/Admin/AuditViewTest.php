<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\PriceHistories\Pages\ListPriceHistories;
use App\Models\AuditLog;
use App\Models\PriceHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class AuditViewTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_admin_sees_audit_rows_and_can_filter_by_actor_and_entity(): void
    {
        $admin = $this->admin();

        $matching = AuditLog::create([
            'actor_id' => $admin->id,
            'action' => 'test.action',
            'entity_type' => 'tour',
            'entity_id' => 1,
            'after_snapshot' => '{"value":1}',
        ]);

        AuditLog::create([
            'actor_id' => null,
            'action' => 'other.action',
            'entity_type' => 'departure',
            'entity_id' => 2,
        ]);

        $this->actingAs($admin)
            ->get('/admin/audit-logs')
            ->assertOk()
            ->assertSee('test.action')
            ->assertSee('tour');

        Livewire::actingAs($admin)
            ->test(ListAuditLogs::class)
            ->filterTable('actor_id', $admin->id)
            ->filterTable('entity_type', 'tour')
            ->assertCanSeeTableRecords([$matching]);
    }

    public function test_admin_sees_price_history_read_only(): void
    {
        $admin = $this->admin();

        PriceHistory::create([
            'entity_type' => 'category_price',
            'entity_id' => 10,
            'moneda_codigo' => 'MXN',
            'old_value' => 150000,
            'new_value' => 200000,
            'changed_by' => $admin->id,
            'changed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/price-histories')
            ->assertOk()
            ->assertSee('2,000.00')
            ->assertSee('1,500.00');

        Livewire::actingAs($admin)
            ->test(ListPriceHistories::class)
            ->assertTableActionDoesNotExist('edit')
            ->assertTableActionDoesNotExist('delete');
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Filament\Widgets\OperationalAlertsWidget;
use App\Models\AuditLog;
use App\Models\OperationalAlert as OperationalAlertRecord;
use App\Services\Alerts\SchedulerHeartbeat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class OperationalAlertsWidgetTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();

        // Keep the widget's stale-heartbeat check out of these assertions.
        SchedulerHeartbeat::touch();
    }

    public function test_only_admins_can_view_the_widget(): void
    {
        $this->assertFalse(OperationalAlertsWidget::canView());

        $this->actingAs($this->staff());
        $this->assertFalse(OperationalAlertsWidget::canView());

        $this->actingAs($this->customer());
        $this->assertFalse(OperationalAlertsWidget::canView());

        $this->actingAs($this->admin());
        $this->assertTrue(OperationalAlertsWidget::canView());
    }

    public function test_an_admin_sees_unresolved_alerts_and_can_resolve_them_with_an_audit_row(): void
    {
        $admin = $this->admin();
        $alert = $this->alert();

        Livewire::actingAs($admin)
            ->test(OperationalAlertsWidget::class)
            ->assertCanSeeTableRecords([$alert])
            ->callTableAction('resolve', $alert);

        $alert->refresh();

        $this->assertNotNull($alert->resolved_at);
        $this->assertSame($admin->id, $alert->resolved_by);

        $audit = AuditLog::query()
            ->where('action', 'alert.resolved')
            ->where('entity_type', 'operational_alert')
            ->where('entity_id', $alert->id)
            ->sole();

        $this->assertSame($admin->id, $audit->actor_id);

        Livewire::actingAs($admin)
            ->test(OperationalAlertsWidget::class)
            ->assertCanNotSeeTableRecords([$alert]);
    }

    public function test_the_widget_lists_alerts_and_shows_the_critical_count(): void
    {
        $admin = $this->admin();

        $error = $this->alert(['severity' => 'error']);
        $this->alert(['severity' => 'warning', 'code' => 'refund.outcome_unknown']);

        Livewire::actingAs($admin)
            ->test(OperationalAlertsWidget::class)
            ->assertCanSeeTableRecords([$error])
            ->assertSee(__('admin.alerts.critical_pending', ['count' => 1]));
    }

    public function test_the_widget_raises_scheduler_stale_after_a_dead_cron(): void
    {
        SchedulerHeartbeat::touch();
        $this->travel(11)->minutes();

        Livewire::actingAs($this->admin())
            ->test(OperationalAlertsWidget::class)
            ->assertSuccessful();

        $this->assertSame(1, OperationalAlertRecord::query()->where('code', 'scheduler.stale')->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function alert(array $overrides = []): OperationalAlertRecord
    {
        return OperationalAlertRecord::query()->create(array_merge([
            'code' => 'payment.paid_without_capacity',
            'severity' => 'critical',
            'title' => 'Pago sin cupo',
            'context' => ['order_id' => 1],
            'occurred_at' => now(),
        ], $overrides));
    }
}

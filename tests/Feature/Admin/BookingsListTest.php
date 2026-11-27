<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\OrderItemsRelationManager;
use App\Models\AuditLog;
use App\Models\Refund;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\Feature\Admin\Concerns\BuildsBookings;
use Tests\TestCase;

class BookingsListTest extends TestCase
{
    use AdminTestHelpers;
    use BuildsBookings;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_staff_and_admin_see_the_bookings_list_and_customers_do_not(): void
    {
        $this->actingAs($this->staff())->get('/admin/orders')->assertOk()->assertSee('Reservas');
        $this->flushSession();
        $this->actingAs($this->admin())->get('/admin/orders')->assertOk();
        $this->flushSession();
        $this->actingAs($this->customer())->get('/admin/orders')->assertForbidden();
    }

    public function test_booking_code_email_and_name_are_searchable(): void
    {
        $first = $this->bookingFixture();
        $second = $this->bookingFixture();

        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(ListOrders::class)
            ->searchTable($first['order']->booking_code)
            ->assertCanSeeTableRecords([$first['order']])
            ->assertCanNotSeeTableRecords([$second['order']]);

        Livewire::actingAs($admin)
            ->test(ListOrders::class)
            ->searchTable($first['order']->contact_email)
            ->assertCanSeeTableRecords([$first['order']])
            ->assertCanNotSeeTableRecords([$second['order']]);

        Livewire::actingAs($admin)
            ->test(ListOrders::class)
            ->searchTable($first['order']->contact_name)
            ->assertCanSeeTableRecords([$first['order']])
            ->assertCanNotSeeTableRecords([$second['order']]);
    }

    public function test_list_filters_by_state_currency_and_departure_date(): void
    {
        $mxn = $this->bookingFixture();
        $usd = $this->bookingFixture(currency: 'USD');
        $cancelled = $this->bookingFixture(orderState: 'cancelada');

        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(ListOrders::class)
            ->filterTable('estado_codigo', 'cancelada')
            ->assertCanSeeTableRecords([$cancelled['order']])
            ->assertCanNotSeeTableRecords([$mxn['order'], $usd['order']]);

        Livewire::actingAs($admin)
            ->test(ListOrders::class)
            ->filterTable('moneda_codigo', 'USD')
            ->assertCanSeeTableRecords([$usd['order']])
            ->assertCanNotSeeTableRecords([$mxn['order']]);

        $date = $mxn['departure']->starts_at->copy()->setTimezone($mxn['departure']->tour->timezone)->format('Y-m-d');
        $far = $this->bookingFixture(offset: 4);

        Livewire::actingAs($admin)
            ->test(ListOrders::class)
            ->filterTable('departure_date', ['from' => $date, 'until' => $date])
            ->assertCanSeeTableRecords([$mxn['order']])
            ->assertCanNotSeeTableRecords([$far['order']]);
    }

    public function test_failed_refunds_show_a_badge_and_a_filter_on_the_list(): void
    {
        $withFailure = $this->bookingFixture();
        $clean = $this->bookingFixture();

        Refund::query()->create([
            'order_id' => $withFailure['order']->id,
            'payment_id' => $withFailure['payment']->id,
            'amount' => 1000,
            'moneda_codigo' => $withFailure['order']->moneda_codigo,
            'estado_codigo' => 'fallido',
            'idempotency_key' => 'test-failed-'.$withFailure['order']->id,
            'reason' => 'test',
        ]);

        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(ListOrders::class)
            ->assertSee('Reembolso fallido');

        Livewire::actingAs($admin)
            ->test(ListOrders::class)
            ->filterTable('refund_attention', true)
            ->assertCanSeeTableRecords([$withFailure['order']])
            ->assertCanNotSeeTableRecords([$clean['order']]);
    }

    public function test_detail_view_shows_contact_state_warnings_terms_invoice_refunds_and_audit(): void
    {
        $fixture = $this->bookingFixture();
        $order = $fixture['order'];

        $order->warningAcks()->create([
            'copied_text' => 'Lleva identificación oficial.',
            'accepted_at' => now(),
        ]);

        $order->forceFill([
            'invoice_requested_at' => now(),
            'terms_accepted_at' => now(),
        ])->save();

        AuditLog::query()->create([
            'action' => 'order.test.entry',
            'entity_type' => 'order',
            'entity_id' => $order->id,
            'after_snapshot' => '{"status":"ok"}',
        ]);

        Refund::query()->create([
            'order_id' => $order->id,
            'payment_id' => $fixture['payment']->id,
            'amount' => 5000,
            'moneda_codigo' => $order->moneda_codigo,
            'estado_codigo' => 'fallido',
            'idempotency_key' => 'detail-'.$order->id,
            'reason' => 'motivo visible',
        ]);

        $component = Livewire::actingAs($this->admin())
            ->test(ViewOrder::class, ['record' => $order->id]);

        $component
            ->assertSee($order->booking_code)
            ->assertSee($order->contact_name)
            ->assertSee($order->contact_email)
            ->assertSee('Confirmada')
            ->assertSee('Lleva identificación oficial.')
            ->assertSee('motivo visible')
            ->assertSee('order.test.entry')
            ->assertSee('Sí')
            ->assertSee('Hay reembolsos fallidos en esta reserva');
    }

    public function test_staff_do_not_see_base_prices_or_amortization_but_admin_do(): void
    {
        $order = $this->makeBookingOrder();
        $item = $this->addBookingItem(
            order: $order,
            basePrice: 123456,
            publicPrice: 234567,
            feeBasisPoints: 250,
            quantity: 2,
        );

        $staffComponent = Livewire::actingAs($this->staff())
            ->test(OrderItemsRelationManager::class, [
                'ownerRecord' => $order,
                'pageClass' => ViewOrder::class,
            ]);

        $staffComponent
            ->assertSee('2,345.67 MXN')
            ->assertDontSee('1,234.56')
            ->assertDontSee('2.5%');

        Livewire::actingAs($this->admin())
            ->test(OrderItemsRelationManager::class, [
                'ownerRecord' => $order,
                'pageClass' => ViewOrder::class,
            ])
            ->assertSee('1,234.56')
            ->assertSee('2.5%');
    }

    public function test_staff_can_view_the_detail_but_admin_only_actions_are_hidden(): void
    {
        $fixture = $this->bookingFixture();
        $order = $fixture['order'];

        $this->actingAs($this->staff())->get("/admin/orders/{$order->id}")->assertOk();

        Livewire::actingAs($this->staff())
            ->test(ViewOrder::class, ['record' => $order->id])
            ->assertActionHidden('refund');

        Livewire::actingAs($this->admin())
            ->test(ViewOrder::class, ['record' => $order->id])
            ->assertActionVisible('refund');

        Livewire::actingAs($this->staff())
            ->test(OrderItemsRelationManager::class, [
                'ownerRecord' => $order,
                'pageClass' => ViewOrder::class,
            ])
            ->assertTableActionHidden('cancel', $fixture['item'])
            ->assertTableActionVisible('reschedule', $fixture['item']);

        Livewire::actingAs($this->admin())
            ->test(OrderItemsRelationManager::class, [
                'ownerRecord' => $order,
                'pageClass' => ViewOrder::class,
            ])
            ->assertTableActionVisible('cancel', $fixture['item'])
            ->assertTableActionVisible('reschedule', $fixture['item']);
    }
}

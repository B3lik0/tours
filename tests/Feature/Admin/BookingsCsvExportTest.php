<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use App\Models\Refund;
use App\Services\Orders\OrderCsvExport;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\Feature\Admin\Concerns\BuildsBookings;
use Tests\TestCase;

class BookingsCsvExportTest extends TestCase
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

    public function test_admin_exports_a_utf8_bom_csv_with_the_bookings_columns(): void
    {
        $this->actingAs($this->admin());

        $first = $this->bookingFixture();
        $second = $this->bookingFixture(currency: 'USD');

        $csv = $this->exportFromList();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Código de reserva', $csv);
        $this->assertStringContainsString('Total reembolsado', $csv);
        $this->assertStringContainsString($first['order']->booking_code, $csv);
        $this->assertStringContainsString($second['order']->booking_code, $csv);
        $this->assertStringContainsString($first['order']->contact_email, $csv);
        $this->assertStringContainsString($second['order']->contact_email, $csv);
        $this->assertStringContainsString('Adulto (12+) x2', $csv);
        $this->assertStringContainsString('Chichén Itzá clásico', $csv);
    }

    public function test_the_export_matches_the_current_search_and_filters(): void
    {
        $this->actingAs($this->admin());

        $first = $this->bookingFixture();
        $second = $this->bookingFixture();

        $component = Livewire::actingAs($this->admin())
            ->test(ListOrders::class)
            ->searchTable($first['order']->booking_code)
            ->filterTable('estado_codigo', 'confirmada');

        $component->callAction('export');

        $csv = $this->decodeDownload($component->effects);

        $this->assertStringContainsString($first['order']->booking_code, $csv);
        $this->assertStringNotContainsString($second['order']->booking_code, $csv);
    }

    public function test_the_refunded_total_excludes_failed_refunds(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $order = $fixture['order'];

        Refund::query()->create([
            'order_id' => $order->id,
            'payment_id' => $fixture['payment']->id,
            'amount' => 5000,
            'moneda_codigo' => $order->moneda_codigo,
            'estado_codigo' => 'completado',
            'idempotency_key' => 'csv-completed-'.$order->id,
            'reason' => 'completed',
        ]);

        Refund::query()->create([
            'order_id' => $order->id,
            'payment_id' => $fixture['payment']->id,
            'amount' => 7000,
            'moneda_codigo' => $order->moneda_codigo,
            'estado_codigo' => 'fallido',
            'idempotency_key' => 'csv-failed-'.$order->id,
            'reason' => 'failed',
        ]);

        $csv = $this->exportFromList();
        $row = $this->rowFor($csv, $order->booking_code);
        $columns = str_getcsv($row);

        $this->assertSame('5000', $columns[12]);
    }

    public function test_formula_injection_is_neutralized_in_every_csv_cell(): void
    {
        $this->actingAs($this->admin());

        $order = $this->makeBookingOrder([
            'contact_name' => '=2+2',
            'contact_phone' => '+52 998 123 4567',
        ]);
        $this->addBookingItem($order);
        $this->addBookingPayment($order);

        $csv = $this->exportFromList();

        $this->assertStringContainsString("'=2+2", $csv);
        $this->assertStringContainsString("'+52 998 123 4567", $csv);

        $service = app(OrderCsvExport::class);
        $this->assertSame(
            ["'=1", "'+1", "'-1", "'@1", "'\t1", "'\r1", 'plain'],
            $service->neutralize(['=1', '+1', '-1', '@1', "\t1", "\r1", 'plain'])
        );
    }

    public function test_staff_cannot_export_csv(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff);

        $this->assertFalse(Gate::allows('export', Order::class));

        Livewire::actingAs($staff)
            ->test(ListOrders::class)
            ->assertActionHidden('export');

        try {
            app(OrderCsvExport::class)->download(Order::query());
            $this->fail('The CSV export should have rejected the staff user.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
    }

    private function exportFromList(): string
    {
        $component = Livewire::actingAs($this->admin())->test(ListOrders::class);
        $component->callAction('export');

        return $this->decodeDownload($component->effects);
    }

    /**
     * @param  array<string, mixed>  $effects
     */
    private function decodeDownload(array $effects): string
    {
        $this->assertNotNull($effects['download'] ?? null, 'The export action did not produce a download.');

        return base64_decode((string) $effects['download']['content']);
    }

    private function rowFor(string $csv, string $bookingCode): string
    {
        foreach (preg_split('/\r\n|\n/', $csv) as $line) {
            if (str_contains($line, $bookingCode)) {
                return $line;
            }
        }

        $this->fail("No CSV row found for {$bookingCode}.");
    }
}

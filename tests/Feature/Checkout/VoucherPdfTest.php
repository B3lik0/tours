<?php

namespace Tests\Feature\Checkout;

use App\Models\Departure;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\TourTraduccion;
use App\Services\Voucher\VoucherPdf;
use Carbon\CarbonImmutable;
use Tests\Feature\Checkout\Concerns\BuildsVoucherOrders;

class VoucherPdfTest extends CheckoutTestCase
{
    use BuildsVoucherOrders;

    public function test_the_service_returns_a_pdf_stream(): void
    {
        $order = $this->voucherOrder();

        $pdf = app(VoucherPdf::class)->render($order, 'es');

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }

    public function test_the_spanish_voucher_contains_every_meeting_point_fact(): void
    {
        $order = $this->voucherOrder('es');
        $html = app(VoucherPdf::class)->html($order, 'es');

        $this->assertStringContainsString($order->booking_code, $html);
        $this->assertStringContainsString('Isla Mujeres en catamarán', $html);
        $this->assertStringContainsString($this->expectedDate($order, 'es'), $html);
        $this->assertStringContainsString($this->expectedTime($order), $html);
        $this->assertStringContainsString('America/Cancun', $html);
        $this->assertStringContainsString('Marina V Marina, km 5.5 de la Zona Hotelera, Cancún.', $html);
        $this->assertStringContainsString('Llega 30 minutos antes de la salida', $html);
        $this->assertStringContainsString('Adulto (12+)', $html);
        // The quantity marker is written as the HTML entity so dompdf renders it with its font.
        $this->assertStringContainsString('&times; 1', $html);
        $this->assertStringContainsString('Las tarifas nacionales requieren presentar identificación oficial', $html);
        $this->assertStringContainsString('Cancelación gratuita hasta 24 horas antes', $html);
        $this->assertStringContainsString('Ana Traveler', $html);
        $this->assertStringContainsString('ana@example.com', $html);
        $this->assertStringContainsString('Muestra este voucher en el punto de encuentro', $html);
        $this->assertStringContainsString(
            route('checkout.success', ['locale' => 'es', 'token' => $order->public_token]),
            $html,
        );
        $this->assertStringContainsString('Voucher de reserva', $html);
    }

    public function test_the_english_voucher_translates_the_same_facts(): void
    {
        $order = $this->voucherOrder('en');
        $html = app(VoucherPdf::class)->html($order, 'en');

        $this->assertStringContainsString('Isla Mujeres Catamaran', $html);
        $this->assertStringContainsString($this->expectedDate($order, 'en'), $html);
        $this->assertStringContainsString('Marina V Marina, km 5.5 Hotel Zone, Cancún.', $html);
        $this->assertStringContainsString('Arrive 30 minutes before departure', $html);
        $this->assertStringContainsString('Adult (12+)', $html);
        $this->assertStringContainsString('National rates require presenting official photo ID', $html);
        $this->assertStringContainsString('Free cancellation up to 24 hours before', $html);
        $this->assertStringContainsString('Show this voucher at the meeting point', $html);
        $this->assertStringContainsString('Check your booking online:', $html);
        $this->assertStringContainsString('Booking voucher', $html);

        $this->assertStringNotContainsString('Código de reserva', $html);
        $this->assertStringNotContainsString('Punto de encuentro', $html);
    }

    public function test_the_voucher_never_shows_a_price_total_or_fee_data(): void
    {
        $order = $this->voucherOrder('es');
        $line = $order->lines()->sole();

        $this->assertSame(150000, (int) $line->public_price);

        $html = app(VoucherPdf::class)->html($order, 'es');

        foreach (['1,500.00', '1500.00', '3,000.00', 'MXN', 'USD', 'base_price', 'fee_percentage', 'Total', 'total', 'Stripe'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $html, "The voucher must not contain [$forbidden].");
        }
    }

    public function test_markup_inside_a_tour_field_is_escaped(): void
    {
        $order = $this->voucherOrder('es');
        $tour = $order->items()->first()->departure->tour;

        TourTraduccion::query()
            ->where('tour_id', $tour->id)
            ->where('idioma_codigo', 'es')
            ->update(['name' => '<script>alert(1)</script><b>Tour</b>']);

        $html = app(VoucherPdf::class)->html($order->fresh(), 'es');

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;&lt;b&gt;Tour&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<b>Tour</b>', $html);
    }

    public function test_cancelled_items_are_excluded_from_the_voucher(): void
    {
        $tour = $this->tour();
        $adult = $this->adult($tour);
        $first = $this->departure($tour);
        $second = Departure::query()->create([
            'tour_id' => $tour->id,
            'starts_at' => CarbonImmutable::now($tour->timezone)->addDays(5)->setTime(9, 0),
            'capacity' => 20,
            'estado_codigo' => 'abierta',
        ]);

        $this->addCart($first, [$adult->id => 1]);
        $this->addCart($second, [$adult->id => 1]);

        $order = $this->startCheckout(['locale' => 'es'])->order->fresh();

        Order::query()->whereKey($order->id)->update(['estado_codigo' => 'confirmada']);
        OrderItem::query()->where('order_id', $order->id)->update(['estado_codigo' => 'confirmado']);
        OrderItem::query()
            ->where('order_id', $order->id)
            ->where('departure_id', $first->id)
            ->update(['estado_codigo' => 'cancelado']);

        $order = $order->fresh();
        $html = app(VoucherPdf::class)->html($order, 'es');

        $this->assertStringNotContainsString($this->expectedDateFor($first, 'es'), $html);
        $this->assertStringContainsString($this->expectedDateFor($second, 'es'), $html);
        $this->assertSame(1, substr_count($html, 'Marina V Marina, km 5.5 de la Zona Hotelera, Cancún.'));
    }

    public function test_an_image_tag_in_a_tour_field_is_never_fetched(): void
    {
        $order = $this->voucherOrder('es');
        $tour = $order->items()->first()->departure->tour;

        $secret = storage_path('voucher-secret-'.uniqid().'.txt');
        file_put_contents($secret, 'TOP-SECRET-VOUCHER-CONTENT');
        $secretUrl = 'file:///'.str_replace('\\', '/', $secret);

        TourTraduccion::query()
            ->where('tour_id', $tour->id)
            ->where('idioma_codigo', 'es')
            ->update([
                'meeting_point' => '<img src="'.$secretUrl.'"><img src="https://example.com/tracker.png">',
            ]);

        try {
            $voucher = app(VoucherPdf::class);
            $html = $voucher->html($order->fresh(), 'es');

            $this->assertStringContainsString('&lt;img src=&quot;file:///', $html);
            $this->assertStringNotContainsString('<img src="file:///', $html);
            $this->assertStringNotContainsString('<img src="https://example.com/tracker.png"', $html);

            $pdf = $voucher->render($order->fresh(), 'es');

            $this->assertStringStartsWith('%PDF', $pdf);
            $this->assertStringNotContainsString('TOP-SECRET-VOUCHER-CONTENT', $pdf);
        } finally {
            @unlink($secret);
        }
    }

    private function expectedDate(Order $order, string $locale): string
    {
        return $this->expectedDateFor($order->items->first()->departure, $locale);
    }

    private function expectedDateFor(Departure $departure, string $locale): string
    {
        return $departure->starts_at->copy()
            ->setTimezone($departure->tour->timezone)
            ->locale($locale)
            ->isoFormat('LL');
    }

    private function expectedTime(Order $order): string
    {
        $departure = $order->items->first()->departure;

        return $departure->starts_at->copy()
            ->setTimezone($departure->tour->timezone)
            ->format('H:i');
    }
}

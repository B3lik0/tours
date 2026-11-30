<?php

namespace Tests\Feature\Checkout;

use App\Models\Departure;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Tests\Feature\Checkout\Concerns\BuildsVoucherOrders;

class VoucherRouteTest extends CheckoutTestCase
{
    use BuildsVoucherOrders;

    public function test_the_voucher_route_returns_an_attachment_pdf_with_private_cache_headers(): void
    {
        $order = $this->voucherOrder('es');

        $response = $this->get('/es/booking/'.$order->public_token.'/voucher.pdf');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="voucher-'.$order->booking_code.'.pdf"')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_an_unknown_token_returns_404(): void
    {
        $this->get('/es/booking/unknown-token/voucher.pdf')->assertNotFound();
    }

    public function test_the_numeric_order_id_never_resolves_the_voucher(): void
    {
        $order = $this->voucherOrder('es');

        $this->get('/es/booking/'.$order->id.'/voucher.pdf')->assertNotFound();
    }

    public function test_pending_expired_and_cancelled_orders_return_404(): void
    {
        $pending = $this->voucherOrder('es', 'pendiente', 'pendiente');
        $expired = $this->voucherOrder('es', 'expirada', 'pendiente');
        $cancelled = $this->voucherOrder('es', 'cancelada', 'confirmado');
        $refunded = $this->voucherOrder('es', 'reembolsada', 'confirmado');

        $this->get('/es/booking/'.$pending->public_token.'/voucher.pdf')->assertNotFound();
        $this->get('/es/booking/'.$expired->public_token.'/voucher.pdf')->assertNotFound();
        $this->get('/es/booking/'.$cancelled->public_token.'/voucher.pdf')->assertNotFound();
        $this->get('/es/booking/'.$refunded->public_token.'/voucher.pdf')->assertNotFound();
    }

    public function test_a_confirmed_order_with_no_confirmed_items_returns_404(): void
    {
        $order = $this->voucherOrder('es');

        OrderItem::query()->where('order_id', $order->id)->update(['estado_codigo' => 'cancelado']);

        $this->get('/es/booking/'.$order->public_token.'/voucher.pdf')->assertNotFound();
    }

    public function test_a_confirmed_order_with_one_cancelled_item_is_still_served(): void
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

        $response = $this->get('/es/booking/'.$order->public_token.'/voucher.pdf');

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_the_voucher_route_is_throttled_per_ip(): void
    {
        for ($request = 1; $request <= 20; $request++) {
            $this->get('/es/booking/unknown-token/voucher.pdf')->assertNotFound();
        }

        $this->get('/es/booking/unknown-token/voucher.pdf')->assertStatus(429);
    }
}

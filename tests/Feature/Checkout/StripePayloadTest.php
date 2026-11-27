<?php

namespace Tests\Feature\Checkout;

use App\Models\CapacityHold;
use App\Models\Order;

class StripePayloadTest extends CheckoutTestCase
{
    public function test_the_checkout_session_payload_matches_the_stripe_contract(): void
    {
        $departure = $this->departure();
        $tour = $departure->tour;
        $adult = $this->adult($tour);
        $child = $this->child($tour);

        $this->addCart($departure, [$adult->id => 2, $child->id => 1]);

        $before = now()->addMinutes(30)->getTimestamp();

        $start = $this->startCheckout();
        $order = $start->order;

        $payload = $this->stripe->createdSessions[0];

        $this->assertSame('payment', $payload['mode']);
        $this->assertSame((string) $order->id, $payload['client_reference_id']);
        $this->assertSame('ana@example.com', $payload['customer_email']);
        $this->assertSame(['card'], $payload['allowed_payment_method_types']);
        $this->assertArrayNotHasKey('payment_method_types', $payload);
        $this->assertSame(['order_id' => (string) $order->id], $payload['metadata']);
        $this->assertSame(['enabled' => false], $payload['automatic_tax']);
        $this->assertFalse($payload['allow_promotion_codes']);
        $this->assertSame(['enabled' => false], $payload['phone_number_collection']);
        $this->assertGreaterThanOrEqual($before, $payload['expires_at']);
        $this->assertLessThanOrEqual($before + 60, $payload['expires_at']);
        $this->assertSame(
            route('checkout.success', ['locale' => 'es', 'token' => $order->public_token]),
            $payload['success_url']
        );
        $this->assertSame(route('cart', ['locale' => 'es']), $payload['cancel_url']);

        $this->assertCount(2, $payload['line_items']);

        $byName = [];

        foreach ($payload['line_items'] as $line) {
            $this->assertSame('mxn', $line['price_data']['currency']);
            $byName[] = $line['price_data']['product_data']['name'];
        }

        $this->assertStringContainsString('Isla Mujeres en catamarán · Adulto (12+)', implode('|', $byName));
        $this->assertStringContainsString('Isla Mujeres en catamarán · Niño (3-11)', implode('|', $byName));

        $adultLine = collect($payload['line_items'])
            ->firstWhere('price_data.product_data.name', 'Isla Mujeres en catamarán · Adulto (12+)');
        $this->assertSame(2, $adultLine['quantity']);
        $this->assertSame(150000, $adultLine['price_data']['unit_amount']);
    }

    public function test_a_stripe_failure_releases_the_holds_and_expires_the_order(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 2]);

        $this->stripe->failCreateSession = true;

        $this->assertCheckoutFails('No pudimos iniciar el pago');

        $order = Order::query()->sole();

        $this->assertSame('expirada', $order->estado_codigo);
        $this->assertNull($order->stripe_session_id);
        $this->assertSame(0, CapacityHold::query()->count());
        $this->assertCount(0, $this->stripe->createdSessions);
    }
}

<?php

namespace Tests\Feature\Checkout;

use App\Services\Stripe\FakeStripeGateway;
use App\Services\Stripe\StripeGateway;
use Tests\Feature\Checkout\Concerns\BuildsCheckout;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StripeGatewayBindingTest extends TestCase
{
    use BuildsCheckout;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootCheckoutEnvironment();
    }

    public function test_the_fake_gateway_is_bound_in_the_testing_environment(): void
    {
        $this->assertInstanceOf(FakeStripeGateway::class, app(StripeGateway::class));
        $this->assertSame(app(StripeGateway::class), app(FakeStripeGateway::class));
    }

    public function test_the_fake_gateway_never_reaches_the_network(): void
    {
        $fake = app(FakeStripeGateway::class);

        $session = $fake->createCheckoutSession([
            'mode' => 'payment',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => ['currency' => 'mxn', 'unit_amount' => 1000, 'product_data' => ['name' => 'Test']],
            ]],
        ]);

        $this->assertSame('cs_test_1', $session->id);
        $this->assertSame('https://checkout.stripe.test/cs_test_1', $session->url);
        $this->assertCount(1, $fake->createdSessions);
    }
}

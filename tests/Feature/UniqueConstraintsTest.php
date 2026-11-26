<?php

namespace Tests\Feature;

use App\Models\CategoryPrice;
use App\Models\DeparturePrice;
use App\Models\Order;
use App\Models\PaymentEvent;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class UniqueConstraintsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_duplicate_natural_keys_are_rejected(): void
    {
        $categoryPrice = CategoryPrice::query()->firstOrFail();

        $this->assertQueryException(fn () => CategoryPrice::create([
            'participant_category_id' => $categoryPrice->participant_category_id,
            'moneda_codigo' => $categoryPrice->moneda_codigo,
            'base_price' => 1,
        ]));

        $departurePrice = DeparturePrice::query()->firstOrFail();

        $this->assertQueryException(fn () => DeparturePrice::create([
            'departure_id' => $departurePrice->departure_id,
            'participant_category_id' => $departurePrice->participant_category_id,
            'moneda_codigo' => $departurePrice->moneda_codigo,
            'base_price' => 1,
        ]));

        PaymentEvent::create([
            'stripe_event_id' => 'evt_duplicate_probe',
            'type' => 'checkout.session.completed',
        ]);

        $this->assertQueryException(fn () => PaymentEvent::create([
            'stripe_event_id' => 'evt_duplicate_probe',
            'type' => 'checkout.session.completed',
        ]));

        $order = $this->makeOrder();

        $this->assertQueryException(fn () => $this->makeOrder([
            'public_token' => $order->public_token,
        ]));

        $this->assertQueryException(fn () => $this->makeOrder([
            'booking_code' => $order->booking_code,
        ]));
    }

    private function makeOrder(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'public_token' => Str::random(40),
            'booking_code' => 'BK'.Str::upper(Str::random(8)),
            'contact_name' => 'Ana López',
            'contact_email' => 'ana@example.com',
            'contact_phone' => '+52 998 000 0000',
            'estado_codigo' => 'pendiente',
            'total' => 150000,
            'moneda_codigo' => 'MXN',
        ], $attributes));
    }

    private function assertQueryException(callable $callback): void
    {
        try {
            $callback();
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Expected the database to reject the write.');
    }
}

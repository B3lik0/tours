<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ForeignKeyConstraintsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_order_rejects_unknown_estado_code(): void
    {
        $this->expectException(QueryException::class);

        $this->makeOrder(['estado_codigo' => 'no_existe']);
    }

    public function test_order_rejects_unknown_currency(): void
    {
        $this->expectException(QueryException::class);

        $this->makeOrder(['moneda_codigo' => 'EUR']);
    }

    private function makeOrder(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'public_token' => Str::random(40),
            'booking_code' => 'BK'.Str::upper(Str::random(8)),
            'contact_name' => 'Ana López',
            'contact_email' => 'ana@example.com',
            'estado_codigo' => 'pendiente',
            'total' => 150000,
            'moneda_codigo' => 'MXN',
        ], $attributes));
    }
}

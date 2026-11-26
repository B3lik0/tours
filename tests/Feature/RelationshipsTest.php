<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemLine;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RelationshipsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_tour_categories_and_prices_are_related(): void
    {
        $tour = Tour::query()->where('slug', 'isla-mujeres-catamaran')->firstOrFail();

        $this->assertCount(5, $tour->categories);

        foreach ($tour->categories as $category) {
            $this->assertSame($tour->id, $category->tour_id);
            $this->assertCount(2, $category->prices);
            $this->assertTrue($category->prices->every(fn ($price) => $price->category->is($category)));
        }

        $this->assertSame(10, $tour->prices()->count());
    }

    public function test_departure_belongs_to_tour(): void
    {
        $tour = Tour::query()->firstOrFail();
        $departure = $tour->departures()->firstOrFail();

        $this->assertTrue($departure->tour->is($tour));
        $this->assertSame('abierta', $departure->estado_codigo);
    }

    public function test_order_items_and_lines_are_related(): void
    {
        $order = Order::create([
            'public_token' => Str::random(40),
            'booking_code' => 'BK'.Str::upper(Str::random(8)),
            'contact_name' => 'Ana López',
            'contact_email' => 'ana@example.com',
            'estado_codigo' => 'pendiente',
            'total' => 150000,
            'moneda_codigo' => 'MXN',
        ]);

        $departure = Tour::query()->firstOrFail()->departures()->firstOrFail();
        $category = $departure->tour->categories()->where('is_reference_from', true)->firstOrFail();

        $item = OrderItem::create([
            'order_id' => $order->id,
            'departure_id' => $departure->id,
            'estado_codigo' => 'confirmado',
            'subtotal' => 150000,
        ]);

        OrderItemLine::create([
            'order_item_id' => $item->id,
            'participant_category_id' => $category->id,
            'name' => 'Adulto (12+)',
            'quantity' => 1,
            'base_price' => 150000,
            'public_price' => 150000,
            'fee_percentage_bp' => 0,
        ]);

        $order->refresh();

        $this->assertCount(1, $order->items);
        $this->assertCount(1, $order->items->first()->lines);
        $this->assertSame('Adulto (12+)', $order->items->first()->lines->first()->name);
        $this->assertSame(1, $order->lines()->count());
    }

    public function test_user_belongs_to_rol(): void
    {
        $user = User::create([
            'name' => 'Staff Tours',
            'email' => 'staff@tours.test',
            'password' => 'password',
            'rol_id' => 'staff',
            'language' => 'es',
            'activo' => true,
        ]);

        $this->assertSame('staff', $user->rol->codigo);
        $this->assertSame('es', $user->idioma->codigo);
        $this->assertTrue($user->activo);
    }
}

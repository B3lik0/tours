<?php

namespace Tests\Feature\Checkout;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendingItemStateCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_alone_provide_the_pending_order_item_state(): void
    {
        // No seeders run here: a database that only ran `migrate` must still
        // hold the catalog row that checkout needs for its foreign key.
        $this->assertDatabaseHas('estado_order_item', ['codigo' => 'pendiente', 'activo' => true]);
    }
}

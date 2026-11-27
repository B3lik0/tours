<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Checkout stores unpaid order items as `pendiente`. The row is part of the
     * schema contract (foreign key target), so it ships with the migrations
     * instead of depending on the catalog seeder having been run.
     */
    public function up(): void
    {
        DB::table('estado_order_item')->insertOrIgnore([
            'codigo' => 'pendiente',
            'nombre' => 'Pendiente',
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Catalog rows are referenced by foreign keys from existing order items; leave them in place.
    }
};

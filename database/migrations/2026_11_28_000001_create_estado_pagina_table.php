<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The catalog rows are inserted here so a database that only ran
     * `migrate` already has every valid page state.
     */
    public function up(): void
    {
        Schema::create('estado_pagina', function (Blueprint $table) {
            $table->string('codigo', 30)->primary();
            $table->string('nombre');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        foreach (['borrador' => 'Borrador', 'publicado' => 'Publicado'] as $codigo => $nombre) {
            DB::table('estado_pagina')->insert([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Catalog rows are never removed by a rollback.
    }
};

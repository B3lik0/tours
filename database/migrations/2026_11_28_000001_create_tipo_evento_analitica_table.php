<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TYPES = [
        'tour_view' => 'Vista del tour',
        'checkout_start' => 'Inicio de pago',
        'payment_completed' => 'Pago completado',
    ];

    public function up(): void
    {
        Schema::create('tipo_evento_analitica', function (Blueprint $table) {
            $table->string('codigo', 30)->primary();
            $table->string('nombre');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        foreach (self::TYPES as $codigo => $nombre) {
            DB::table('tipo_evento_analitica')->insert([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * The catalog rows are the event-type contract used by the application;
     * a rollback keeps them in place.
     */
    public function down(): void
    {
        //
    }
};

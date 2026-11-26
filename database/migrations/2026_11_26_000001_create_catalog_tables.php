<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idioma', function (Blueprint $table) {
            $table->string('codigo', 5)->primary();
            $table->string('nombre');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('moneda', function (Blueprint $table) {
            $table->string('codigo', 3)->primary();
            $table->string('nombre');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('rol', function (Blueprint $table) {
            $table->string('codigo', 20)->primary();
            $table->string('nombre');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        foreach (['estado_tour', 'estado_salida', 'estado_orden', 'estado_order_item', 'estado_pago', 'estado_reembolso', 'tipo_advertencia'] as $catalog) {
            Schema::create($catalog, function (Blueprint $table) {
                $table->string('codigo', 30)->primary();
                $table->string('nombre');
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['tipo_advertencia', 'estado_reembolso', 'estado_pago', 'estado_order_item', 'estado_orden', 'estado_salida', 'estado_tour', 'rol', 'moneda', 'idioma'] as $catalog) {
            Schema::dropIfExists($catalog);
        }
    }
};

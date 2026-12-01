<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('severidad_alerta', function (Blueprint $table) {
            $table->string('codigo', 16)->primary();
            $table->string('nombre');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        DB::table('severidad_alerta')->insert([
            ['codigo' => 'info', 'nombre' => 'Información', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['codigo' => 'warning', 'nombre' => 'Aviso', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['codigo' => 'error', 'nombre' => 'Error', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['codigo' => 'critical', 'nombre' => 'Crítico', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('operational_alert', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64);
            $table->string('severity', 16);
            $table->string('title', 255);
            $table->text('context');
            $table->string('dedupe_key', 190)->nullable();
            // Occurrences of the same open alert, so repeats do not flood the table.
            $table->unsignedInteger('occurrences')->default(1);
            $table->timestamp('occurred_at');
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['resolved_at', 'occurred_at']);
            $table->index('dedupe_key');
            $table->foreign('severity')->references('codigo')->on('severidad_alerta');
        });
    }

    /**
     * The catalog rows are seeded data, but the tables must still go with the
     * migration: DatabaseMigrations (used by the webhook email tests) rolls
     * every migration back, and the users FK would otherwise block dropping
     * the users table.
     */
    public function down(): void
    {
        Schema::dropIfExists('operational_alert');
        Schema::dropIfExists('severidad_alerta');
    }
};

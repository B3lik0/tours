<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_event', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_evento_codigo', 30);
            $table->dateTime('occurred_at');
            $table->foreignId('tour_id')->nullable()->constrained('tour')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('order')->nullOnDelete();
            $table->char('visitor_hash', 64);
            $table->char('locale', 2);
            $table->string('moneda_codigo', 3)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('tipo_evento_codigo')->references('codigo')->on('tipo_evento_analitica');
            $table->foreign('moneda_codigo')->references('codigo')->on('moneda');
            $table->index(['tipo_evento_codigo', 'occurred_at']);
            $table->index(['tour_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_event');
    }
};

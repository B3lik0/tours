<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participant_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('tour')->cascadeOnDelete();
            $table->unsignedTinyInteger('age_from')->default(0);
            $table->unsignedTinyInteger('age_to')->nullable();
            $table->boolean('is_national')->default(false);
            $table->boolean('occupies_capacity')->default(true);
            $table->boolean('is_reference_from')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['tour_id', 'position']);
        });

        Schema::create('participant_category_traduccion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_category_id')->constrained('participant_category')->cascadeOnDelete();
            $table->string('idioma_codigo', 5);
            $table->string('name', 100);
            $table->timestamps();

            $table->unique(['participant_category_id', 'idioma_codigo'], 'participant_category_traduccion_unique');
            $table->foreign('idioma_codigo')->references('codigo')->on('idioma');
        });

        Schema::create('category_price', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_category_id')->constrained('participant_category')->cascadeOnDelete();
            $table->string('moneda_codigo', 3);
            $table->unsignedBigInteger('base_price');
            $table->timestamps();

            $table->unique(['participant_category_id', 'moneda_codigo']);
            $table->foreign('moneda_codigo')->references('codigo')->on('moneda');
        });

        Schema::create('departure', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('tour')->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->unsignedInteger('capacity')->default(0);
            $table->string('estado_codigo', 30)->default('abierta');
            $table->timestamps();

            $table->index(['tour_id', 'starts_at']);
            $table->foreign('estado_codigo')->references('codigo')->on('estado_salida');
        });

        Schema::create('departure_price', function (Blueprint $table) {
            $table->id();
            $table->foreignId('departure_id')->constrained('departure')->cascadeOnDelete();
            $table->foreignId('participant_category_id')->constrained('participant_category')->cascadeOnDelete();
            $table->string('moneda_codigo', 3);
            $table->unsignedBigInteger('base_price');
            $table->timestamps();

            $table->unique(['departure_id', 'participant_category_id', 'moneda_codigo'], 'departure_price_unique');
            $table->foreign('moneda_codigo')->references('codigo')->on('moneda');
        });

        Schema::create('fee_amortization_config', function (Blueprint $table) {
            $table->id();
            $table->string('moneda_codigo', 3)->unique();
            $table->unsignedSmallInteger('percentage_bp')->default(0);
            $table->string('rounding_rule', 10)->default('ceil');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('moneda_codigo')->references('codigo')->on('moneda');
        });

        Schema::create('tour_warning', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('tour')->cascadeOnDelete();
            $table->string('tipo_advertencia_codigo', 30);
            $table->unsignedBigInteger('amount')->nullable();
            $table->string('moneda_codigo', 3)->nullable();
            $table->boolean('requires_acceptance')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['tour_id', 'position']);
            $table->foreign('tipo_advertencia_codigo')->references('codigo')->on('tipo_advertencia');
            $table->foreign('moneda_codigo')->references('codigo')->on('moneda');
        });

        Schema::create('tour_warning_traduccion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_warning_id')->constrained('tour_warning')->cascadeOnDelete();
            $table->string('idioma_codigo', 5);
            $table->text('text');
            $table->timestamps();

            $table->unique(['tour_warning_id', 'idioma_codigo']);
            $table->foreign('idioma_codigo')->references('codigo')->on('idioma');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_warning_traduccion');
        Schema::dropIfExists('tour_warning');
        Schema::dropIfExists('fee_amortization_config');
        Schema::dropIfExists('departure_price');
        Schema::dropIfExists('departure');
        Schema::dropIfExists('category_price');
        Schema::dropIfExists('participant_category_traduccion');
        Schema::dropIfExists('participant_category');
    }
};

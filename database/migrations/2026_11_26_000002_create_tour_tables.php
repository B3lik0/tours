<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 200)->unique();
            $table->string('estado_codigo', 30)->default('borrador');
            $table->unsignedSmallInteger('duration_minutes')->default(0);
            $table->string('timezone', 64)->default('America/Cancun');
            $table->unsignedSmallInteger('booking_cutoff_hours')->default(24);
            $table->unsignedSmallInteger('cancellation_hours')->default(24);
            $table->unsignedSmallInteger('min_people')->default(1);
            $table->unsignedSmallInteger('max_people')->default(10);
            $table->boolean('requires_adult')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('featured_order')->nullable();
            $table->timestamps();

            $table->foreign('estado_codigo')->references('codigo')->on('estado_tour');
            $table->index(['is_featured', 'featured_order']);
        });

        Schema::create('tour_traduccion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('tour')->cascadeOnDelete();
            $table->string('idioma_codigo', 5);
            $table->string('name');
            $table->string('summary', 500)->nullable();
            $table->text('description')->nullable();
            $table->text('includes')->nullable();
            $table->text('excludes')->nullable();
            $table->string('location', 200)->nullable();
            $table->text('meeting_point')->nullable();
            $table->text('arrival_instructions')->nullable();
            $table->timestamps();

            $table->unique(['tour_id', 'idioma_codigo']);
            $table->foreign('idioma_codigo')->references('codigo')->on('idioma');
        });

        Schema::create('tour_idioma', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('tour')->cascadeOnDelete();
            $table->string('idioma_codigo', 5);
            $table->timestamps();

            $table->unique(['tour_id', 'idioma_codigo']);
            $table->foreign('idioma_codigo')->references('codigo')->on('idioma');
        });

        Schema::create('tour_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('tour')->cascadeOnDelete();
            $table->text('url');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['tour_id', 'position']);
        });

        Schema::create('tour_media_traduccion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_media_id')->constrained('tour_media')->cascadeOnDelete();
            $table->string('idioma_codigo', 5);
            $table->text('alt');
            $table->timestamps();

            $table->unique(['tour_media_id', 'idioma_codigo']);
            $table->foreign('idioma_codigo')->references('codigo')->on('idioma');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_media_traduccion');
        Schema::dropIfExists('tour_media');
        Schema::dropIfExists('tour_idioma');
        Schema::dropIfExists('tour_traduccion');
        Schema::dropIfExists('tour');
    }
};

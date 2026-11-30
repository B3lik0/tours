<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('estado_codigo', 30)->default('borrador');
            $table->boolean('is_legal')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('estado_codigo')->references('codigo')->on('estado_pagina');
        });

        Schema::create('page_traduccion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('page')->cascadeOnDelete();
            $table->string('idioma_codigo', 5);
            $table->string('title');
            $table->longText('body')->nullable();
            $table->timestamps();

            $table->unique(['page_id', 'idioma_codigo']);
            $table->foreign('idioma_codigo')->references('codigo')->on('idioma');
        });

        Schema::create('site_setting', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_setting');
        Schema::dropIfExists('page_traduccion');
        Schema::dropIfExists('page');
    }
};

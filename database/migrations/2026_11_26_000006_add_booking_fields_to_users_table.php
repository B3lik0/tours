<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('rol_id', 20)->default('customer')->after('password');
            $table->string('language', 5)->default('es')->after('rol_id');
            $table->boolean('activo')->default(true)->after('language');

            $table->foreign('rol_id')->references('codigo')->on('rol');
            $table->foreign('language')->references('codigo')->on('idioma');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['rol_id']);
            $table->dropForeign(['language']);
            $table->dropColumn(['rol_id', 'language', 'activo']);
        });
    }
};

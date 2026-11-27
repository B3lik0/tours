<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order', function (Blueprint $table) {
            $table->string('locale', 2)->default('es')->after('moneda_codigo');
            $table->timestamp('confirmation_email_sent_at')->nullable();
            $table->unsignedTinyInteger('confirmation_email_attempts')->default(0);
            $table->timestamp('confirmation_email_last_attempt_at')->nullable();
            $table->timestamp('internal_notice_sent_at')->nullable();
            $table->timestamp('late_payment_email_sent_at')->nullable();

            $table->foreign('locale')->references('codigo')->on('idioma');
        });
    }

    public function down(): void
    {
        Schema::table('order', function (Blueprint $table) {
            $table->dropForeign(['locale']);
            $table->dropColumn([
                'locale',
                'confirmation_email_sent_at',
                'confirmation_email_attempts',
                'confirmation_email_last_attempt_at',
                'internal_notice_sent_at',
                'late_payment_email_sent_at',
            ]);
        });
    }
};

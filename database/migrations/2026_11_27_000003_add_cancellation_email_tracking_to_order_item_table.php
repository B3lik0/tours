<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_item', function (Blueprint $table) {
            $table->timestamp('cancellation_email_sent_at')->nullable();
            $table->unsignedTinyInteger('cancellation_email_attempts')->default(0);
            $table->timestamp('cancellation_email_last_attempt_at')->nullable();
            $table->timestamp('cancellation_internal_notice_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_item', function (Blueprint $table) {
            $table->dropColumn([
                'cancellation_email_sent_at',
                'cancellation_email_attempts',
                'cancellation_email_last_attempt_at',
                'cancellation_internal_notice_sent_at',
            ]);
        });
    }
};

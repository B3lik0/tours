<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order', function (Blueprint $table) {
            $table->id();
            $table->string('public_token', 64)->unique();
            $table->string('booking_code', 20)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('contact_phone', 30)->nullable();
            $table->string('estado_codigo', 30)->default('pendiente');
            $table->unsignedBigInteger('total')->default(0);
            $table->string('moneda_codigo', 3);
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('invoice_requested_at')->nullable();
            $table->string('stripe_session_id', 255)->nullable()->unique();
            $table->timestamps();

            $table->index('contact_email');
            $table->foreign('estado_codigo')->references('codigo')->on('estado_orden');
            $table->foreign('moneda_codigo')->references('codigo')->on('moneda');
        });

        Schema::create('payment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('order')->cascadeOnDelete();
            $table->string('stripe_payment_intent_id', 255)->nullable()->unique();
            $table->unsignedBigInteger('amount');
            $table->string('moneda_codigo', 3);
            $table->string('estado_codigo', 30)->default('pendiente');
            $table->timestamps();

            $table->foreign('moneda_codigo')->references('codigo')->on('moneda');
            $table->foreign('estado_codigo')->references('codigo')->on('estado_pago');
        });

        Schema::create('order_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('order')->cascadeOnDelete();
            $table->foreignId('departure_id')->constrained('departure')->restrictOnDelete();
            $table->string('estado_codigo', 30)->default('confirmado');
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->timestamps();

            $table->index('order_id');
            $table->index('departure_id');
            $table->foreign('estado_codigo')->references('codigo')->on('estado_order_item');
        });

        Schema::create('order_item_line', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_item')->cascadeOnDelete();
            $table->foreignId('participant_category_id')->constrained('participant_category')->restrictOnDelete();
            $table->string('name', 100);
            $table->unsignedSmallInteger('quantity');
            $table->unsignedBigInteger('base_price');
            $table->unsignedBigInteger('public_price');
            $table->unsignedSmallInteger('fee_percentage_bp')->default(0);
            $table->timestamps();

            $table->index('order_item_id');
        });

        Schema::create('order_warning_ack', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('order')->cascadeOnDelete();
            $table->text('copied_text');
            $table->unsignedBigInteger('amount')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('capacity_hold', function (Blueprint $table) {
            $table->id();
            $table->foreignId('departure_id')->constrained('departure')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('order')->cascadeOnDelete();
            $table->unsignedSmallInteger('people');
            $table->dateTime('expires_at');
            $table->timestamps();

            $table->index(['departure_id', 'expires_at']);
            $table->index('expires_at');
        });

        Schema::create('payment_event', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_event_id', 255)->unique();
            $table->string('type', 100);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('refund', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('order')->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_item')->nullOnDelete();
            $table->foreignId('payment_id')->constrained('payment')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('moneda_codigo', 3);
            $table->string('estado_codigo', 30)->default('pendiente');
            $table->string('stripe_refund_id', 255)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->foreign('moneda_codigo')->references('codigo')->on('moneda');
            $table->foreign('estado_codigo')->references('codigo')->on('estado_reembolso');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund');
        Schema::dropIfExists('payment_event');
        Schema::dropIfExists('capacity_hold');
        Schema::dropIfExists('order_warning_ack');
        Schema::dropIfExists('order_item_line');
        Schema::dropIfExists('order_item');
        Schema::dropIfExists('payment');
        Schema::dropIfExists('order');
    }
};

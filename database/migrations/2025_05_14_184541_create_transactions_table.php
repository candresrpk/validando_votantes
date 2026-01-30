<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_sale',255)->unique();
            $table->integer('payment_total');
            $table->string('years',255)->nullable();
            $table->string('electoral_categories_id',255)->nullable();
            $table->text('departments_id')->nullable();
            $table->text('cities_id')->nullable();
            $table->longText('candidates')->nullable();
            $table->boolean('status')->default(false)->comment('0: sin cargar a plan, 1: cargada a plan')->index();
            $table->timestamp('revised_at')->nullable();
            $table->string('link_payment',300);
            $table->string('payment_id',300)->nullable()->index();
            $table->text('payment_response')->nullable();
            $table->tinyInteger('payment_origin_change')->default(0)->comment('0: Sin cambios, 1: Cambio desde Webhook, 2: Cambio desde CRON')->index();
            $table->tinyInteger('payment_status')->default(0)->comment('0: pendiente, 1: aprobada, 2: rechazada')->index();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('subscription_plan_id')->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};

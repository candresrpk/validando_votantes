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
        Schema::create('log_apipayment', function (Blueprint $table) {
            $table->id();
            $table->string('reference_sale',255)->index();
            $table->text('payment_response');
            $table->tinyInteger('payment_status')->default(0)->comment('0: pendiente, 1: aprobada, 2: rechazada')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_apipayment');
    }
};

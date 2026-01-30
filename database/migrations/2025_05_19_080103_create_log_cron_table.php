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
        Schema::create('log_cron', function (Blueprint $table) {
            $table->id();
            $table->string('name',150);
            $table->string('description',255)->nullable();
            $table->integer('count_registers')->default(0);
            $table->dateTime('date_initial');
            $table->dateTime('date_final');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_cron');
    }
};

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
        Schema::create('subscription_plan_user', function (Blueprint $table) {
            $table->id();
            $table->string('years',255)->nullable();
            $table->string('electoral_categories_id',255)->nullable();
            $table->text('departments_id')->nullable();
            $table->text('cities_id')->nullable();
            $table->longText('candidates')->nullable();
            $table->dateTime('start_date')->nullable();
            $table->dateTime('expiration_date')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('user_id')->unique()->constrained();
            $table->foreignId('subscription_plan_id')->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_plan_user');
    }
};

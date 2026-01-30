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
        Schema::create('config_history_electoral', function (Blueprint $table) {
            $table->id();
            $table->year('year')->unique();
            $table->string('table_name_history_electoral',70);
            $table->string('table_name_history_stadistics',70);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('config_history_electoral');
    }
};

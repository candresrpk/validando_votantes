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
        Schema::create('potential_contacts', function (Blueprint $table) {
            $table->id();
            $table->string('candidate_code',10)->index();
            $table->string('candidate_name',255);
            $table->dateTime('checked_at')->nullable();
            $table->boolean('checked')->default(false);
            $table->integer('user_id')->index();
            $table->integer('user_id_checked')->index()->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('potential_contacts');
    }
};

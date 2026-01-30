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
        Schema::create('voters', function (Blueprint $table) {
            $table->id();
            $table->string('document',15);
            $table->string('email',255)->nullable();
            $table->string('first_name',255)->nullable();
            $table->string('last_name',255)->nullable();
            $table->string('phone',15)->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('gender', ['M', 'F', 'O'])->default('O')->nullable();
            $table->integer('department_id')->nullable();
            $table->integer('city_id')->nullable();
            $table->string('commune',200)->nullable();
            $table->string('neighborhood',200)->nullable();
            $table->string('address',255)->nullable();
            $table->enum('profile',['FRIEND','LEADER','DYNAMIZER'])->default('FRIEND');
            $table->integer('user_id')->index()->nullable();
            $table->integer('place_id')->index()->nullable();
            $table->string('voting_table_number',4)->nullable();
            $table->integer('user_id_created')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('voter');
    }
};

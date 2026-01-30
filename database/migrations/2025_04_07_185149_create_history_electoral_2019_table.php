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
        Schema::create('history_electoral_2019', function (Blueprint $table) {
            $table->id();
            $table->string('zone_code',4)->index();
            $table->string('place_code',3)->index();
            $table->string('place_name',255);
            $table->string('place_latitude',50);
            $table->string('place_longitude',50);
            $table->string('place_address',255);
            $table->string('voting_table_number',4)->index();
            $table->string('commune_code',4)->index();
            $table->string('commune_name',255);
            $table->string('electoral_party_code',10)->index();
            $table->string('electoral_party_name',255);
            $table->string('candidate_code',10)->index();
            $table->string('candidate_name',255);
            $table->integer('total_votes');
            $table->integer('total_votes_male');
            $table->integer('total_votes_female');
            $table->integer('total_votes_blank');
            $table->integer('total_votes_null');
            $table->integer('total_votes_unmarked');
            $table->integer('electoral_participation');
            $table->integer('electoral_potential');
            //Foraneas
            $table->foreignId('electoral_category_id')->constrained();
            $table->foreignId('department_id')->constrained();
            $table->foreignId('city_id')->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('history_electoral_2019');
    }
};

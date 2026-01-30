<?php

namespace Database\Factories;

use App\Models\City;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Model>
 */
class HistoryElectoralFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $department = Department::inRandomOrder()->first();
        $city = City::where('department_id', $department->id)->inRandomOrder()->first();

        return [
            'electoral_category_id' => $this->faker->numberBetween(1, 5),
            'city_id' => $city->id,
            'department_id' => $department->id,
            'zone_code' => $this->faker->randomNumber(3),
            'place_code' => $this->faker->randomNumber(3),
            'place_name' => $this->faker->text(50),
            'place_latitude' => $this->faker->latitude(5, 10),
            'place_longitude' => $this->faker->longitude(-70, -80),
            'place_address' => $this->faker->address(),
            'voting_table_number' => $this->faker->randomNumber(3),
            'commune_code' => $this->faker->randomNumber(3),
            'commune_name' => $this->faker->text(50),
            'electoral_party_code' => $this->faker->randomNumber(3),
            'electoral_party_name' => $this->faker->text(50),
            'candidate_code' => $this->faker->randomNumber(3),
            'candidate_name' => $this->faker->name(),
            'total_votes' => $this->faker->randomNumber(1),
            'total_votes_male' => $this->faker->randomNumber(1),
            'total_votes_female' => $this->faker->randomNumber(1),
            'total_votes_null' => $this->faker->randomNumber(1),
            'total_votes_blank' => $this->faker->randomNumber(1),
            'total_votes_unmarked' => $this->faker->randomNumber(1),
            'electoral_participation' => $this->faker->randomNumber(1),
            'electoral_potential' => $this->faker->randomNumber(1),
        ];
    }
}

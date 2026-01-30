<?php

namespace Database\Seeders;

use App\Models\ElectoralCategorie;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ElectoralCategoriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ElectoralCategorie::create(['name' => 'Gobernador', 'description' => 'Gobernador','order' => 1]);
        ElectoralCategorie::create(['name' => 'Concejo', 'description' => 'Concejo','order' => 4]);
        ElectoralCategorie::create(['name' => 'Asamblea', 'description' => 'Asamblea','order' => 2]);
        ElectoralCategorie::create(['name' => 'Alcalde', 'description' => 'Alcalde','order' => 3]);
        ElectoralCategorie::create(['name' => 'JAL', 'description' => 'Junta Administración Local','order' => 5]);
    }
}

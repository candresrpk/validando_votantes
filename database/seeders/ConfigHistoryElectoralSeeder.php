<?php

namespace Database\Seeders;

use App\Models\ConfigHistoryElectoral;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ConfigHistoryElectoralSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ConfigHistoryElectoral::create([
            'year' => '2019',
            'table_name_history_electoral' => 'history_electoral_2019',
            'table_name_history_stadistics' => 'history_electoral_2019'
        ]);

        ConfigHistoryElectoral::create([
            'year' => '2023',
            'table_name_history_electoral' => 'history_electoral_2023',
            'table_name_history_stadistics' => 'history_electoral_2023'
        ]);
    }
}

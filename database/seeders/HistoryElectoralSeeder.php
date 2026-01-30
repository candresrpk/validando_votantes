<?php

namespace Database\Seeders;

use App\Models\HistoryElectoral;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HistoryElectoralSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        HistoryElectoral::factory()->count(10000)->create();
    }
}

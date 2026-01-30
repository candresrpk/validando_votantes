<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            UsersSeeder::class,
            ElectoralCategoriesSeeder::class,
            DepartmentsSeeder::class,
            CitiesSeeder::class,
            ConfigHistoryElectoralSeeder::class,
            HistoryElectoralSeeder::class,
            SubscriptionPlanSeeder::class
        ]);
    }
}

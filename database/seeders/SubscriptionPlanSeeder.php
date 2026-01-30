<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subscriptionPlans = [
            [
                'name' => 'Acceso total',
                'description' => 'Acceso a toda la información',
                'price' => 1000000,
                'status' => true,
                'access_type' => 'total_access'
            ],
            [
                'name' => 'Plan individual',
                'description' => 'Acceso a una o varias características disponibles a tu elección',
                'price' => 0,
                'status' => true,
                'access_type' => 'conditional'
            ],
        ];

        foreach($subscriptionPlans as $plan)
        {
            SubscriptionPlan::create($plan);
        }
    }
}

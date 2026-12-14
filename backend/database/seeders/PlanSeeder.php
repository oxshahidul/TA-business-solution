<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Starter', 'slug' => 'starter', 'price' => 0, 'limits' => ['users' => 2, 'warehouses' => 1]],
            ['name' => 'Professional', 'slug' => 'professional', 'price' => 990, 'limits' => ['users' => 10, 'warehouses' => 5]],
            ['name' => 'Enterprise', 'slug' => 'enterprise', 'price' => 4990, 'limits' => ['users' => 100, 'warehouses' => 50]],
        ] as $plan) {
            Plan::firstOrCreate(['slug' => $plan['slug']], array_merge($plan, [
                'billing_cycle' => 'monthly',
                'description' => $plan['name'].' plan',
                'is_active' => true,
            ]));
        }
    }
}

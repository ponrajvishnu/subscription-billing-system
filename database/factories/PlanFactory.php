<?php

namespace Database\Factories;

use App\Models\Merchant;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition()
    {
        return [
            'merchant_id' => Merchant::factory(),
            'name' => 'Plan ' . $this->faker->unique()->word(),
            'base_price' => '1000.00',
            'billing_cycle' => 'monthly',
            'included_units' => 10000,
            'overage_rate' => '0.100000',
        ];
    }
}

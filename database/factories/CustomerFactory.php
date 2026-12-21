<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition()
    {
        return [
            'merchant_id' => Merchant::factory(),
            'name' => 'Customer ' . $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
        ];
    }
}

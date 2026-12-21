<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition()
    {
        $merchant = Merchant::factory()->create();

        return [
            'merchant_id' => $merchant->id,
            'customer_id' => Customer::factory()->for($merchant),
            'plan_id' => Plan::factory()->for($merchant),
            'starts_at' => now()->startOfMonth(),
            'ends_at' => null,
            'status' => 'active',
            'billing_period_start' => now()->startOfMonth()->toDateString(),
            'billing_period_end' => now()->addMonth()->startOfMonth()->toDateString(),
        ];
    }
}

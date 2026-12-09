<?php

namespace Database\Factories;

use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

class PlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'name' => 'Growth',
            'base_price' => 1000.00,
            'billing_cycle' => 'monthly',
            'included_units' => 100000,
            'overage_rate' => 0.05,
            'active' => true,
        ];
    }
}
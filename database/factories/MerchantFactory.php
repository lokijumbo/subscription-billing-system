<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MerchantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_name' => fake()->company(),
            'user_id' => User::factory()->merchant(),
            'active' => true,
        ];
    }
}
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'CUST-'.fake()->unique()->numerify('####'),
            'name' => fake()->company(),
            'city' => fake()->city(),
        ];
    }
}

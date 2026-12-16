<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SupplierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'SUP-'.fake()->unique()->numerify('####'),
            'name' => fake()->company(),
            'contact_person' => fake()->name(),
            'payment_term_days' => 30,
        ];
    }
}

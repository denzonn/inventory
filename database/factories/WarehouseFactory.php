<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

class WarehouseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'code' => 'GDG-'.strtoupper(fake()->unique()->bothify('??##')),
            'name' => 'Gudang '.fake()->streetName(),
        ];
    }
}

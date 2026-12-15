<?php

namespace Database\Factories;

use App\Models\VehicleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Vehicle>
 */
class VehicleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vehicle_category_id' => VehicleCategory::factory(),
            'plate_number' => strtoupper(fake()->unique()->bothify('?? #### ??')),
            'brand' => fake()->randomElement(['Toyota', 'Honda', 'Suzuki', 'Yamaha']),
            'model' => fake()->word(),
            'year' => fake()->numberBetween(2018, 2025),
            'seats' => fake()->randomElement([2, 5, 7]),
            'daily_rate' => fake()->numberBetween(100, 800) * 1000,
            'status' => 'available',
            'description' => fake()->sentence(),
        ];
    }
}

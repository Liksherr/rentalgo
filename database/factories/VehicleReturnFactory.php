<?php

namespace Database\Factories;

use App\Models\Rental;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\VehicleReturn>
 */
class VehicleReturnFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rental_id' => Rental::factory(),
            'returned_at' => now(),
            'condition' => 'good',
            'late_fee' => 0,
            'damage_fee' => 0,
        ];
    }
}

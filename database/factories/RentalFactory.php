<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Rental>
 */
class RentalFactory extends Factory
{
    public function definition(): array
    {
        $vehicle = Vehicle::factory();
        $start = fake()->dateTimeBetween('now', '+30 days');
        $end = (clone $start)->modify('+'.fake()->numberBetween(1, 7).' days');
        $days = (int) $start->diff($end)->days;
        $dailyRate = 350000;

        return [
            'booking_code' => 'RG-'.strtoupper(fake()->unique()->bothify('##########')),
            'user_id' => User::factory(),
            'vehicle_id' => $vehicle,
            'starts_on' => $start->format('Y-m-d'),
            'ends_on' => $end->format('Y-m-d'),
            'rental_days' => $days,
            'daily_rate' => $dailyRate,
            'total_amount' => $days * $dailyRate,
            'status' => 'pending',
        ];
    }
}

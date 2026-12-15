<?php

namespace Database\Factories;

use App\Models\Rental;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rental_id' => Rental::factory(),
            'method' => fake()->randomElement(['bank_transfer', 'cash', 'e_wallet']),
            'amount' => 350000,
            'status' => 'pending',
        ];
    }
}

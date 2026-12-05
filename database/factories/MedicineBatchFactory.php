<?php

namespace Database\Factories;

use App\Models\Medicine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MedicineBatch>
 */
class MedicineBatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'medicine_id' => Medicine::factory(),
            'batch_number' => sprintf('BATCH-%s', strtoupper(fake()->unique()->bothify('##??'))),
            'quantity' => fake()->numberBetween(10, 100),
            'expiry_date' => fake()->dateTimeBetween('+3 months', '+2 years')->format('Y-m-d'),
            'received_at' => now()->toDateString(),
        ];
    }
}

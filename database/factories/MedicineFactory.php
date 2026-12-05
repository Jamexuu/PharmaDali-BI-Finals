<?php

namespace Database\Factories;

use App\Enums\MedicineCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Medicine>
 */
class MedicineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => sprintf('PD-%s-%s', strtoupper(fake()->lexify('???')), fake()->unique()->numerify('###')),
            'name' => fake()->words(2, true),
            'generic_name' => fake()->words(2, true),
            'dosage' => fake()->randomElement(['250mg', '500mg', '10mg', '60mL']),
            'category' => fake()->randomElement(MedicineCategory::values()),
            'unit' => fake()->randomElement(['tab', 'cap', 'bottle', 'softgel']),
            'price' => fake()->randomFloat(2, 5, 150),
            'stock' => fake()->numberBetween(10, 200),
            'reorder_level' => 15,
            'expiry_date' => fake()->dateTimeBetween('+6 months', '+2 years')->format('Y-m-d'),
            'requires_prescription' => fake()->boolean(30),
        ];
    }
}

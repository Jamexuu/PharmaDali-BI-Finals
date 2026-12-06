<?php

namespace Database\Factories;

use App\Enums\MedicineCategory;
use App\Models\Medicine;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TransactionItem>
 */
class TransactionItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unitPrice = fake()->randomFloat(2, 5, 100);
        $quantity = fake()->numberBetween(1, 5);

        return [
            'transaction_id' => Transaction::factory(),
            'medicine_id' => Medicine::factory(),
            'medicine_sku' => sprintf('PD-%s', strtoupper(fake()->bothify('???-###'))),
            'medicine_name' => fake()->words(2, true),
            'medicine_generic_name' => fake()->word(),
            'medicine_dosage' => fake()->randomElement(['500mg', '250mg', '10mg']),
            'medicine_category' => fake()->randomElement(MedicineCategory::values()),
            'medicine_unit' => fake()->randomElement(['tab', 'cap', 'bottle']),
            'requires_prescription' => false,
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'line_total' => round($unitPrice * $quantity, 2),
        ];
    }
}

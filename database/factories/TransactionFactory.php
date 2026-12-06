<?php

namespace Database\Factories;

use App\Enums\CustomerDiscountType;
use App\Enums\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 20, 500);
        $vatableSales = round($subtotal / 1.12, 2);
        $vatAmount = round($subtotal - $vatableSales, 2);

        return [
            'reference_no' => sprintf('PD-%s-%03d', now()->format('Ymd'), fake()->unique()->numberBetween(1, 999)),
            'user_id' => User::factory(),
            'cashier_name' => fake()->name(),
            'cashier_admin_id' => sprintf('ADM-%s-%s', strtoupper(fake()->bothify('####')), strtoupper(fake()->randomLetter())),
            'discount_type' => CustomerDiscountType::Regular,
            'payment_method' => PaymentMethod::Cash,
            'items_count' => fake()->numberBetween(1, 10),
            'subtotal' => $subtotal,
            'vatable_sales' => $vatableSales,
            'vat_amount' => $vatAmount,
            'discount_amount' => 0,
            'total_amount' => $subtotal,
            'cash_tendered' => $subtotal,
            'change_amount' => 0,
            'transacted_at' => now(),
        ];
    }
}

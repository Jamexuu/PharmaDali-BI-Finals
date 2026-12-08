<?php

namespace App\Actions\Pos;

use App\Enums\CustomerDiscountType;
use App\Enums\PaymentMethod;
use Illuminate\Validation\ValidationException;

class CalculateSaleTotalsAction
{
    private const VAT_RATE = 0.12;

    private const SENIOR_PWD_DISCOUNT_RATE = 0.20;

    /**
     * Compute VAT, Senior/PWD discount, total due, cash tendered, and change for a sale.
     *
     * @return array{
     *     subtotal: float,
     *     vatable_sales: float,
     *     vat_amount: float,
     *     discount_amount: float,
     *     total_amount: float,
     *     cash_tendered: float,
     *     change_amount: float
     * }
     *
     * @throws ValidationException
     */
    public function execute(
        float $subtotal,
        CustomerDiscountType $discountType,
        PaymentMethod $paymentMethod,
        float|int|string|null $rawCashTendered = null,
        bool $validateCashTendered = true,
    ): array {
        $subtotal = round($subtotal, 2);

        if ($discountType === CustomerDiscountType::SeniorPwd) {
            $vatExemptRaw = $subtotal / (1 + self::VAT_RATE);
            $vatExemptRounded = round($vatExemptRaw, 2);
            $vatableSales = 0.0;
            $vatAmount = 0.0;
            $discountAmount = round($vatExemptRaw * self::SENIOR_PWD_DISCOUNT_RATE, 2);
            $totalAmount = round(max(0.0, $vatExemptRounded - $discountAmount), 2);
        } else {
            $vatableSales = round($subtotal / (1 + self::VAT_RATE), 2);
            $vatAmount = round($subtotal - $vatableSales, 2);
            $discountAmount = 0.0;
            $totalAmount = $subtotal;
        }

        if ($paymentMethod === PaymentMethod::Cash) {
            if ($rawCashTendered !== null && $rawCashTendered !== '') {
                $cashTendered = round((float) $rawCashTendered, 2);
                if ($cashTendered < $totalAmount) {
                    if ($validateCashTendered) {
                        throw ValidationException::withMessages([
                            'cash_tendered' => 'Cash tendered is less than the total amount due.',
                        ]);
                    }

                    $cashTendered = $totalAmount;
                }
            } else {
                $cashTendered = $totalAmount;
            }

            $changeAmount = round(max(0.0, $cashTendered - $totalAmount), 2);
        } else {
            $cashTendered = $totalAmount;
            $changeAmount = 0.0;
        }

        return [
            'subtotal' => $subtotal,
            'vatable_sales' => $vatableSales,
            'vat_amount' => $vatAmount,
            'discount_amount' => $discountAmount,
            'total_amount' => $totalAmount,
            'cash_tendered' => $cashTendered,
            'change_amount' => $changeAmount,
        ];
    }
}

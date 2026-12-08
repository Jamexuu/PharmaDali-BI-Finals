<?php

namespace App\Actions\Pos;

use App\Enums\MedicineCategory;
use App\Models\Medicine;

class BuildTransactionItemSnapshotAction
{
    /**
     * Build a normalized historical transaction line-item snapshot from a medicine record.
     *
     * @return array{
     *     medicine_id: int,
     *     medicine_sku: string,
     *     medicine_name: string,
     *     medicine_generic_name: string,
     *     medicine_dosage: string,
     *     medicine_category: string,
     *     medicine_unit: string,
     *     requires_prescription: bool,
     *     unit_price: float,
     *     quantity: int,
     *     line_total: float
     * }
     */
    public function execute(Medicine $medicine, int $quantity, ?float $unitPrice = null): array
    {
        $resolvedUnitPrice = round($unitPrice ?? (float) $medicine->price, 2);
        $lineTotal = round($resolvedUnitPrice * $quantity, 2);

        $category = $medicine->category instanceof MedicineCategory
            ? $medicine->category->value
            : (string) $medicine->category;

        return [
            'medicine_id' => $medicine->id,
            'medicine_sku' => $medicine->sku,
            'medicine_name' => $medicine->name,
            'medicine_generic_name' => $medicine->generic_name,
            'medicine_dosage' => $medicine->dosage,
            'medicine_category' => $category,
            'medicine_unit' => $medicine->unit,
            'requires_prescription' => (bool) $medicine->requires_prescription,
            'unit_price' => $resolvedUnitPrice,
            'quantity' => $quantity,
            'line_total' => $lineTotal,
        ];
    }
}

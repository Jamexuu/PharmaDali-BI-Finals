<?php

namespace App\Actions\Inventory;

use App\Models\Medicine;
use App\Models\MedicineBatch;

class SyncMedicineStockAction
{
    /**
     * Recalculate a medicine's total stock and nearest active expiry date from its batches.
     */
    public function execute(Medicine $medicine): void
    {
        $batches = $medicine->batches()->get();

        $totalStock = (int) $batches->sum('quantity');
        $nearestActiveBatch = null;

        /** @var MedicineBatch $batch */
        foreach ($batches as $batch) {
            if ($batch->quantity > 0) {
                $nearestActiveBatch = $batch;
                break;
            }
        }

        /** @var MedicineBatch|null $fallbackBatch */
        $fallbackBatch = $batches->first();

        $medicine->forceFill([
            'stock' => $totalStock,
            'expiry_date' => $nearestActiveBatch?->expiry_date ?? $fallbackBatch?->expiry_date ?? $medicine->expiry_date,
        ])->save();
    }
}

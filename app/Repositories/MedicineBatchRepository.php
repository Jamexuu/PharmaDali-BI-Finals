<?php

namespace App\Repositories;

use App\Models\Medicine;
use App\Models\MedicineBatch;

class MedicineBatchRepository
{
    /**
     * Create a new batch record under a medicine.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(Medicine $medicine, array $attributes): MedicineBatch
    {
        /** @var MedicineBatch $batch */
        $batch = $medicine->batches()->create($attributes);

        return $batch;
    }

    /**
     * Lock and fetch a specific batch belonging to a medicine.
     */
    public function findForMedicineForUpdate(Medicine $medicine, int $batchId): MedicineBatch
    {
        /** @var MedicineBatch $batch */
        $batch = $medicine->batches()
            ->whereKey($batchId)
            ->lockForUpdate()
            ->firstOrFail();

        return $batch;
    }

    /**
     * Upsert a batch record keyed by batch number for a medicine.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateOrCreateByNumber(Medicine $medicine, string $batchNumber, array $attributes): MedicineBatch
    {
        /** @var MedicineBatch $batch */
        $batch = $medicine->batches()->updateOrCreate(
            ['batch_number' => strtoupper($batchNumber)],
            $attributes
        );

        return $batch;
    }

    /**
     * Delete a batch by its batch number under a medicine (e.g., auto-backfilled placeholders).
     */
    public function deleteByBatchNumber(Medicine $medicine, string $batchNumber): void
    {
        $medicine->batches()
            ->where('batch_number', $batchNumber)
            ->delete();
    }

    /**
     * Increment a batch's on-hand quantity.
     */
    public function incrementQuantity(MedicineBatch $batch, int $quantity): void
    {
        $batch->increment('quantity', $quantity);
    }

    /**
     * Decrement a batch's on-hand quantity.
     */
    public function decrementQuantity(MedicineBatch $batch, int $quantity): void
    {
        $batch->decrement('quantity', $quantity);
    }
}

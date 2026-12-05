<?php

namespace App\Services;

use App\Enums\StockAdjustmentType;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatchStockService
{
    /**
     * Recalculate a medicine's total stock and nearest active expiry date from its batches.
     */
    public function syncMedicineFromBatches(Medicine $medicine): void
    {
        $batches = $medicine->batches()->get();

        $totalStock = (int) $batches->sum('quantity');
        $nearestActiveBatch = $batches->first(fn (MedicineBatch $batch) => $batch->quantity > 0);
        $fallbackBatch = $batches->first();

        $medicine->forceFill([
            'stock' => $totalStock,
            'expiry_date' => $nearestActiveBatch?->expiry_date ?? $fallbackBatch?->expiry_date ?? $medicine->expiry_date,
        ])->save();
    }

    /**
     * Deduct stock using FEFO (First-Expired, First-Out) across active batches.
     *
     * @throws ValidationException
     */
    public function deductFefo(Medicine $medicine, int $quantity, string $errorField = 'quantity'): void
    {
        $batches = $medicine->batches()
            ->where('quantity', '>', 0)
            ->lockForUpdate()
            ->get();

        if ($batches->isEmpty()) {
            if ($quantity > $medicine->stock) {
                throw ValidationException::withMessages([
                    $errorField => "Insufficient stock for {$medicine->name}. Only {$medicine->stock} remaining.",
                ]);
            }

            $medicine->decrement('stock', $quantity);

            return;
        }

        $available = (int) $batches->sum('quantity');

        if ($quantity > $available) {
            throw ValidationException::withMessages([
                $errorField => "Insufficient stock for {$medicine->name}. Only {$available} remaining.",
            ]);
        }

        $remaining = $quantity;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $deduct = min($remaining, (int) $batch->quantity);
            $batch->decrement('quantity', $deduct);
            $remaining -= $deduct;
        }

        $this->syncMedicineFromBatches($medicine);
    }

    /**
     * Create a new batch for a medicine and sync aggregate stock.
     *
     * @param  array<string, mixed>  $data
     */
    public function addBatch(Medicine $medicine, array $data): MedicineBatch
    {
        return DB::transaction(function () use ($medicine, $data): MedicineBatch {
            $batch = $medicine->batches()->create([
                'batch_number' => $data['batch_number'],
                'quantity' => (int) $data['quantity'],
                'expiry_date' => $data['expiry_date'],
                'received_at' => $data['received_at'] ?? now()->toDateString(),
            ]);

            $this->syncMedicineFromBatches($medicine);

            return $batch;
        });
    }

    /**
     * Update an existing batch belonging to a medicine and sync aggregate stock.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateBatch(Medicine $medicine, MedicineBatch $batch, array $data): MedicineBatch
    {
        $this->assertBatchBelongsToMedicine($medicine, $batch);

        return DB::transaction(function () use ($medicine, $batch, $data): MedicineBatch {
            $batch->update([
                'batch_number' => $data['batch_number'],
                'quantity' => (int) $data['quantity'],
                'expiry_date' => $data['expiry_date'],
                'received_at' => $data['received_at'] ?? $batch->received_at,
            ]);

            $this->syncMedicineFromBatches($medicine);

            return $batch;
        });
    }

    /**
     * Delete a batch belonging to a medicine and sync aggregate stock.
     */
    public function deleteBatch(Medicine $medicine, MedicineBatch $batch): string
    {
        $this->assertBatchBelongsToMedicine($medicine, $batch);
        $batchNumber = $batch->batch_number;

        DB::transaction(function () use ($medicine, $batch): void {
            $batch->delete();
            $this->syncMedicineFromBatches($medicine);
        });

        return $batchNumber;
    }

    /**
     * Perform a stock-in or stock-out adjustment against a specific batch, new batch, or FEFO order.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function adjustStock(Medicine $medicine, array $data): string
    {
        $type = StockAdjustmentType::from($data['type']);
        $quantity = (int) $data['quantity'];
        $batchId = isset($data['batch_id']) ? (int) $data['batch_id'] : null;

        return DB::transaction(function () use ($medicine, $type, $quantity, $batchId, $data): string {
            if ($type === StockAdjustmentType::Out) {
                return $this->processStockOut($medicine, $quantity, $batchId);
            }

            return $this->processStockIn($medicine, $quantity, $batchId, $data);
        });
    }

    private function processStockOut(Medicine $medicine, int $quantity, ?int $batchId): string
    {
        if ($batchId !== null) {
            /** @var MedicineBatch $batch */
            $batch = $medicine->batches()->whereKey($batchId)->lockForUpdate()->firstOrFail();

            if ($quantity > $batch->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot deduct {$quantity} units from {$batch->batch_number}. Only {$batch->quantity} left in this batch.",
                ]);
            }

            $batch->decrement('quantity', $quantity);
            $this->syncMedicineFromBatches($medicine);

            return "Deducted {$quantity} {$medicine->unit}(s) from batch {$batch->batch_number} of {$medicine->name}.";
        }

        $this->deductFefo($medicine, $quantity, 'quantity');

        return "Deducted {$quantity} {$medicine->unit}(s) from {$medicine->name} (FEFO).";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function processStockIn(Medicine $medicine, int $quantity, ?int $batchId, array $data): string
    {
        if ($batchId !== null) {
            /** @var MedicineBatch $batch */
            $batch = $medicine->batches()->whereKey($batchId)->lockForUpdate()->firstOrFail();
            $batch->increment('quantity', $quantity);
            $this->syncMedicineFromBatches($medicine);

            return "Added {$quantity} {$medicine->unit}(s) to batch {$batch->batch_number} of {$medicine->name}.";
        }

        if (! empty($data['batch_number'])) {
            $medicine->batches()->create([
                'batch_number' => $data['batch_number'],
                'quantity' => $quantity,
                'expiry_date' => $data['expiry_date'],
                'received_at' => now()->toDateString(),
            ]);
            $this->syncMedicineFromBatches($medicine);

            return "Added new batch {$data['batch_number']} ({$quantity} {$medicine->unit}s) to {$medicine->name}.";
        }

        /** @var MedicineBatch|null $latestBatch */
        $latestBatch = $medicine->batches()->reorder('expiry_date', 'desc')->lockForUpdate()->first();
        if ($latestBatch) {
            $latestBatch->increment('quantity', $quantity);
            $this->syncMedicineFromBatches($medicine);
        } else {
            $medicine->increment('stock', $quantity);
        }

        return "Added {$quantity} {$medicine->unit}(s) for {$medicine->name}.";
    }

    private function assertBatchBelongsToMedicine(Medicine $medicine, MedicineBatch $batch): void
    {
        abort_unless($batch->medicine_id === $medicine->id, 404);
    }
}

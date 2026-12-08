<?php

namespace App\Actions\Inventory;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Repositories\MedicineBatchRepository;
use Illuminate\Validation\ValidationException;

class DeductFefoStockAction
{
    public function __construct(
        private readonly MedicineBatchRepository $batchRepository,
        private readonly SyncMedicineStockAction $syncMedicineStock,
    ) {}

    /**
     * Deduct stock using FEFO (First-Expired, First-Out) across active batches.
     *
     * @throws ValidationException
     */
    public function execute(Medicine $medicine, int $quantity, string $errorField = 'quantity'): void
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

        /** @var MedicineBatch $batch */
        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $deduct = min($remaining, (int) $batch->quantity);
            $this->batchRepository->decrementQuantity($batch, $deduct);
            $remaining -= $deduct;
        }

        $this->syncMedicineStock->execute($medicine);
    }
}

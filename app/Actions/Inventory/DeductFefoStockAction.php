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
    public function execute(
        Medicine $medicine,
        int $quantity,
        string $errorField = 'quantity',
        bool $excludeExpired = true,
    ): void {
        if (! $medicine->batches()->exists()) {
            if ($quantity > $medicine->stock) {
                throw ValidationException::withMessages([
                    $errorField => "Insufficient stock for {$medicine->name}. Only {$medicine->stock} remaining.",
                ]);
            }

            $medicine->decrement('stock', $quantity);

            return;
        }

        $batchesQuery = $medicine->batches()->where('quantity', '>', 0);

        if ($excludeExpired) {
            $batchesQuery->whereDate('expiry_date', '>=', today()->toDateString());
        }

        $batches = $batchesQuery->lockForUpdate()->get();
        $available = (int) $batches->sum('quantity');

        if ($quantity > $available) {
            $message = $excludeExpired
                ? "Insufficient non-expired stock for {$medicine->name}. Only {$available} sellable remaining."
                : "Insufficient stock for {$medicine->name}. Only {$available} remaining.";

            throw ValidationException::withMessages([
                $errorField => $message,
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

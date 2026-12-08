<?php

namespace App\Services;

use App\Actions\Inventory\SyncMedicineStockAction;
use App\Models\Medicine;
use App\Repositories\MedicineBatchRepository;
use App\Repositories\MedicineRepository;
use App\Traits\FormatsMedicinePayload;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    use FormatsMedicinePayload;

    public function __construct(
        private readonly MedicineRepository $medicineRepository,
        private readonly MedicineBatchRepository $batchRepository,
        private readonly SyncMedicineStockAction $syncMedicineStock,
    ) {}

    /**
     * Fetch all medicines with batches formatted for the inventory UI.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function listMedicines(): Collection
    {
        return $this->formatMedicineCollection(
            $this->medicineRepository->allWithBatchesOrderedByName()
        );
    }

    /**
     * Create a new medicine along with its initial stock batch when applicable.
     *
     * @param  array<string, mixed>  $data
     */
    public function createMedicine(array $data): Medicine
    {
        $initialStock = (int) ($data['stock'] ?? 0);
        $batchNumber = $data['batch_number'] ?? null;
        $expiryDate = $data['expiry_date'] ?? null;

        unset($data['batch_number']);

        return DB::transaction(function () use ($data, $initialStock, $batchNumber, $expiryDate): Medicine {
            $medicine = $this->medicineRepository->create($data);

            if ($initialStock > 0 || $batchNumber) {
                $this->batchRepository->create($medicine, [
                    'batch_number' => $batchNumber ?: sprintf('%s-B01', $medicine->sku),
                    'quantity' => $initialStock,
                    'expiry_date' => $expiryDate ?: now()->addYear()->toDateString(),
                    'received_at' => now()->toDateString(),
                ]);

                $this->syncMedicineStock->execute($medicine);
            }

            return $medicine;
        });
    }

    /**
     * Update medicine metadata while preserving batch-managed stock totals.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateMedicine(Medicine $medicine, array $data): Medicine
    {
        unset($data['batch_number']);

        if ($medicine->batches()->exists()) {
            unset($data['stock'], $data['expiry_date']);
        }

        $medicine->update($data);

        return $medicine;
    }

    /**
     * Delete a medicine record and return its identifying label info.
     *
     * @return array{name: string, sku: string}
     */
    public function deleteMedicine(Medicine $medicine): array
    {
        $meta = [
            'name' => $medicine->name,
            'sku' => $medicine->sku,
        ];

        $medicine->delete();

        return $meta;
    }
}

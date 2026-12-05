<?php

namespace App\Services;

use App\Models\Medicine;
use App\Traits\FormatsMedicinePayload;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    use FormatsMedicinePayload;

    public function __construct(
        private readonly BatchStockService $batchStockService,
    ) {}

    /**
     * Fetch all medicines with batches formatted for the inventory UI.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function listMedicines(): Collection
    {
        /** @var Collection<int, Medicine> $medicines */
        $medicines = Medicine::query()
            ->with('batches')
            ->orderBy('name')
            ->get();

        return $this->formatMedicineCollection($medicines);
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
            $medicine = Medicine::create($data);

            if ($initialStock > 0 || $batchNumber) {
                $medicine->batches()->create([
                    'batch_number' => $batchNumber ?: sprintf('%s-B01', $medicine->sku),
                    'quantity' => $initialStock,
                    'expiry_date' => $expiryDate ?: now()->addYear()->toDateString(),
                    'received_at' => now()->toDateString(),
                ]);

                $this->batchStockService->syncMedicineFromBatches($medicine);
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

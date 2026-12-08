<?php

namespace App\Traits;

use App\Enums\MedicineCategory;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use Illuminate\Support\Collection;

trait FormatsMedicinePayload
{
    /**
     * Format a single medicine batch for frontend consumption.
     *
     * @return array<string, mixed>
     */
    protected function formatBatch(MedicineBatch $batch): array
    {
        return [
            'id' => $batch->id,
            'medicineId' => $batch->medicine_id,
            'batchNumber' => $batch->batch_number,
            'quantity' => (int) $batch->quantity,
            'expiryDate' => $batch->expiry_date?->format('Y-m-d') ?? '',
            'receivedAt' => $batch->received_at?->format('Y-m-d'),
        ];
    }

    /**
     * Format a medicine (including its batches) for frontend consumption.
     *
     * @return array<string, mixed>
     */
    protected function formatMedicine(Medicine $medicine): array
    {
        /** @var Collection<int, MedicineBatch> $batches */
        $batches = $medicine->relationLoaded('batches')
            ? $medicine->batches
            : $medicine->batches()->get();

        $today = today();

        /** @var MedicineBatch|null $nearestActiveBatch */
        $nearestActiveBatch = $batches->first(
            fn (MedicineBatch $batch) => $batch->quantity > 0 && ($batch->expiry_date === null || ! $batch->expiry_date->lt($today))
        ) ?? $batches->first(fn (MedicineBatch $batch) => $batch->quantity > 0);
        $category = $medicine->category instanceof MedicineCategory
            ? $medicine->category->value
            : (string) $medicine->category;

        return [
            'id' => $medicine->id,
            'sku' => $medicine->sku,
            'name' => $medicine->name,
            'genericName' => $medicine->generic_name,
            'dosage' => $medicine->dosage,
            'category' => $category,
            'unit' => $medicine->unit,
            'price' => (float) $medicine->price,
            'stock' => (int) $medicine->stock,
            'reorderLevel' => (int) $medicine->reorder_level,
            'expiryDate' => $nearestActiveBatch?->expiry_date?->format('Y-m-d') ?? $medicine->expiry_date?->format('Y-m-d'),
            'requiresPrescription' => (bool) $medicine->requires_prescription,
            'batches' => $batches->map(fn (MedicineBatch $batch) => $this->formatBatch($batch))->values()->all(),
        ];
    }

    /**
     * Format a collection of medicines for frontend consumption.
     *
     * @param  Collection<int, Medicine>  $medicines
     * @return Collection<int, array<string, mixed>>
     */
    protected function formatMedicineCollection(Collection $medicines): Collection
    {
        return $medicines
            ->map(fn (Medicine $medicine) => $this->formatMedicine($medicine))
            ->values();
    }
}

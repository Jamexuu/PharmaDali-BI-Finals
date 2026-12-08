<?php

namespace App\Repositories;

use App\Models\Medicine;
use Illuminate\Database\Eloquent\Collection;

class MedicineRepository
{
    /**
     * Fetch all medicines without relations.
     *
     * @return Collection<int, Medicine>
     */
    public function all(): Collection
    {
        return Medicine::query()->get();
    }

    /**
     * Fetch all medicines eager-loaded with their batches, ordered alphabetically by name.
     *
     * @return Collection<int, Medicine>
     */
    public function allWithBatchesOrderedByName(): Collection
    {
        return Medicine::query()
            ->with('batches')
            ->orderBy('name')
            ->get();
    }

    /**
     * Create a new medicine record.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Medicine
    {
        return Medicine::query()->create($attributes);
    }

    /**
     * Lock and fetch a medicine by primary key inside a database transaction.
     */
    public function findForUpdate(int $medicineId): Medicine
    {
        /** @var Medicine $medicine */
        $medicine = Medicine::query()
            ->whereKey($medicineId)
            ->lockForUpdate()
            ->firstOrFail();

        return $medicine;
    }

    /**
     * Upsert a medicine record keyed by its SKU.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateOrCreateBySku(string $sku, array $attributes): Medicine
    {
        return Medicine::query()->updateOrCreate(
            ['sku' => strtoupper($sku)],
            $attributes
        );
    }
}

<?php

namespace App\Repositories;

use App\Models\Medicine;
use Illuminate\Database\Eloquent\Collection;

class MedicineRepository
{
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

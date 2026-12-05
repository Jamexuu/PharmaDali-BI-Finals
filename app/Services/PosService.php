<?php

namespace App\Services;

use App\Models\Medicine;
use App\Traits\FormatsMedicinePayload;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PosService
{
    use FormatsMedicinePayload;

    public function __construct(
        private readonly BatchStockService $batchStockService,
    ) {}

    /**
     * Fetch the live medicine catalog formatted for the POS terminal.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function listCatalog(): Collection
    {
        /** @var Collection<int, Medicine> $medicines */
        $medicines = Medicine::query()
            ->with('batches')
            ->orderBy('name')
            ->get();

        return $this->formatMedicineCollection($medicines);
    }

    /**
     * Deduct stock for all line items in a POS sale using FEFO batch ordering.
     *
     * @param  list<array{id: int, quantity: int}>  $items
     */
    public function checkout(array $items): void
    {
        DB::transaction(function () use ($items): void {
            foreach ($items as $line) {
                $medicine = Medicine::query()
                    ->whereKey($line['id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->batchStockService->deductFefo($medicine, (int) $line['quantity'], 'items');
            }
        });
    }
}

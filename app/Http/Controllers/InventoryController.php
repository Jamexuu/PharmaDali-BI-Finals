<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inventory\AdjustStockRequest;
use App\Http\Requests\Inventory\MedicineBatchRequest;
use App\Http\Requests\Inventory\MedicineRequest;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Services\BatchStockService;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly BatchStockService $batchStockService,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Inventory', [
            'medicines' => $this->inventoryService->listMedicines(),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(MedicineRequest $request): RedirectResponse
    {
        $medicine = $this->inventoryService->createMedicine($request->validated());

        return $this->successResponse(
            "Added {$medicine->name} ({$medicine->sku}) to inventory.",
            'inventory.index',
        );
    }

    public function update(MedicineRequest $request, Medicine $medicine): RedirectResponse
    {
        $updated = $this->inventoryService->updateMedicine($medicine, $request->validated());

        return $this->successResponse(
            "Updated {$updated->name} ({$updated->sku}).",
            'inventory.index',
        );
    }

    public function storeBatch(MedicineBatchRequest $request, Medicine $medicine): RedirectResponse
    {
        $batch = $this->batchStockService->addBatch($medicine, $request->validated());

        return $this->successResponse(
            "Added batch {$batch->batch_number} ({$batch->quantity} {$medicine->unit}s) to {$medicine->name}.",
            'inventory.index',
        );
    }

    public function updateBatch(MedicineBatchRequest $request, Medicine $medicine, MedicineBatch $batch): RedirectResponse
    {
        $updated = $this->batchStockService->updateBatch($medicine, $batch, $request->validated());

        return $this->successResponse(
            "Updated batch {$updated->batch_number} for {$medicine->name}.",
            'inventory.index',
        );
    }

    public function destroyBatch(Medicine $medicine, MedicineBatch $batch): RedirectResponse
    {
        $batchNumber = $this->batchStockService->deleteBatch($medicine, $batch);

        return $this->successResponse(
            "Removed batch {$batchNumber} from {$medicine->name}.",
            'inventory.index',
        );
    }

    public function adjustStock(AdjustStockRequest $request, Medicine $medicine): RedirectResponse
    {
        $message = $this->batchStockService->adjustStock($medicine, $request->validated());

        return $this->successResponse($message, 'inventory.index');
    }

    public function destroy(Medicine $medicine): RedirectResponse
    {
        $deleted = $this->inventoryService->deleteMedicine($medicine);

        return $this->successResponse(
            "Removed {$deleted['name']} ({$deleted['sku']}) from inventory.",
            'inventory.index',
        );
    }
}

<?php

namespace App\Services;

use App\Actions\Inventory\DeductFefoStockAction;
use App\Actions\Pos\BuildTransactionItemSnapshotAction;
use App\Actions\Pos\CalculateSaleTotalsAction;
use App\Enums\CustomerDiscountType;
use App\Enums\PaymentMethod;
use App\Models\Medicine;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\MedicineRepository;
use App\Traits\FormatsMedicinePayload;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosService
{
    use FormatsMedicinePayload;

    public function __construct(
        private readonly MedicineRepository $medicineRepository,
        private readonly DeductFefoStockAction $deductFefoStock,
        private readonly BuildTransactionItemSnapshotAction $buildTransactionItemSnapshot,
        private readonly CalculateSaleTotalsAction $calculateSaleTotals,
        private readonly TransactionService $transactionService,
    ) {}

    /**
     * Fetch the live medicine catalog formatted for the POS terminal.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function listCatalog(): Collection
    {
        return $this->formatMedicineCollection(
            $this->medicineRepository->allWithBatchesOrderedByName()
        );
    }

    /**
     * Deduct stock via FEFO and persist a normalized POS transaction with its line items.
     *
     * @param  array{
     *     items: list<array{id: int, quantity: int}>,
     *     discount_type?: string,
     *     payment_method?: string,
     *     cash_tendered?: float|int|string|null
     * }  $payload
     *
     * @throws ValidationException
     */
    public function checkout(User $cashier, array $payload): Transaction
    {
        $discountType = CustomerDiscountType::from($payload['discount_type'] ?? CustomerDiscountType::Regular->value);
        $paymentMethod = PaymentMethod::from($payload['payment_method'] ?? PaymentMethod::Cash->value);
        $rawCashTendered = $payload['cash_tendered'] ?? null;

        /** @var array<int, int> $quantitiesByMedicineId */
        $quantitiesByMedicineId = [];
        foreach ($payload['items'] as $line) {
            $medicineId = (int) $line['id'];
            $quantitiesByMedicineId[$medicineId] = ($quantitiesByMedicineId[$medicineId] ?? 0) + (int) $line['quantity'];
        }

        return DB::transaction(function () use ($cashier, $quantitiesByMedicineId, $discountType, $paymentMethod, $rawCashTendered): Transaction {
            $lineSnapshots = [];
            $subtotal = 0.0;
            $itemsCount = 0;

            foreach ($quantitiesByMedicineId as $medicineId => $quantity) {
                /** @var Medicine $medicine */
                $medicine = Medicine::query()
                    ->whereKey($medicineId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->deductFefoStock->execute($medicine, $quantity, 'items');

                $snapshot = $this->buildTransactionItemSnapshot->execute($medicine, $quantity);
                $subtotal = round($subtotal + $snapshot['line_total'], 2);
                $itemsCount += $quantity;
                $lineSnapshots[] = $snapshot;
            }

            $totals = $this->calculateSaleTotals->execute(
                subtotal: $subtotal,
                discountType: $discountType,
                paymentMethod: $paymentMethod,
                rawCashTendered: $rawCashTendered,
            );

            $transaction = Transaction::query()->create([
                'reference_no' => $this->transactionService->generateNextReferenceNo(lock: true),
                'user_id' => $cashier->id,
                'cashier_name' => $cashier->name,
                'cashier_admin_id' => $cashier->admin_id ?? 'ADMIN',
                'discount_type' => $discountType,
                'payment_method' => $paymentMethod,
                'items_count' => $itemsCount,
                'subtotal' => $totals['subtotal'],
                'vatable_sales' => $totals['vatable_sales'],
                'vat_amount' => $totals['vat_amount'],
                'discount_amount' => $totals['discount_amount'],
                'total_amount' => $totals['total_amount'],
                'cash_tendered' => $totals['cash_tendered'],
                'change_amount' => $totals['change_amount'],
                'transacted_at' => now(),
            ]);

            $transaction->items()->createMany($lineSnapshots);

            return $transaction->load('items');
        });
    }
}

<?php

namespace App\Services;

use App\Enums\CustomerDiscountType;
use App\Enums\MedicineCategory;
use App\Enums\PaymentMethod;
use App\Models\Medicine;
use App\Models\Transaction;
use App\Models\User;
use App\Traits\FormatsMedicinePayload;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosService
{
    use FormatsMedicinePayload;

    private const VAT_RATE = 0.12;

    private const SENIOR_PWD_DISCOUNT_RATE = 0.20;

    public function __construct(
        private readonly BatchStockService $batchStockService,
        private readonly TransactionService $transactionService,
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

                $this->batchStockService->deductFefo($medicine, $quantity, 'items');

                $unitPrice = round((float) $medicine->price, 2);
                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal = round($subtotal + $lineTotal, 2);
                $itemsCount += $quantity;

                $category = $medicine->category instanceof MedicineCategory
                    ? $medicine->category->value
                    : (string) $medicine->category;

                $lineSnapshots[] = [
                    'medicine_id' => $medicine->id,
                    'medicine_sku' => $medicine->sku,
                    'medicine_name' => $medicine->name,
                    'medicine_generic_name' => $medicine->generic_name,
                    'medicine_dosage' => $medicine->dosage,
                    'medicine_category' => $category,
                    'medicine_unit' => $medicine->unit,
                    'requires_prescription' => (bool) $medicine->requires_prescription,
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ];
            }

            if ($discountType === CustomerDiscountType::SeniorPwd) {
                $vatExemptRaw = $subtotal / (1 + self::VAT_RATE);
                $vatExemptRounded = round($vatExemptRaw, 2);
                $vatableSales = 0.0;
                $vatAmount = 0.0;
                $discountAmount = round($vatExemptRaw * self::SENIOR_PWD_DISCOUNT_RATE, 2);
                $totalAmount = round(max(0.0, $vatExemptRounded - $discountAmount), 2);
            } else {
                $vatableSales = round($subtotal / (1 + self::VAT_RATE), 2);
                $vatAmount = round($subtotal - $vatableSales, 2);
                $discountAmount = 0.0;
                $totalAmount = $subtotal;
            }

            if ($paymentMethod === PaymentMethod::Cash) {
                if ($rawCashTendered !== null && $rawCashTendered !== '') {
                    $cashTendered = round((float) $rawCashTendered, 2);
                    if ($cashTendered < $totalAmount) {
                        throw ValidationException::withMessages([
                            'cash_tendered' => 'Cash tendered is less than the total amount due.',
                        ]);
                    }
                } else {
                    $cashTendered = $totalAmount;
                }

                $changeAmount = round(max(0.0, $cashTendered - $totalAmount), 2);
            } else {
                $cashTendered = $totalAmount;
                $changeAmount = 0.0;
            }

            $transaction = Transaction::query()->create([
                'reference_no' => $this->transactionService->generateNextReferenceNo(lock: true),
                'user_id' => $cashier->id,
                'cashier_name' => $cashier->name,
                'cashier_admin_id' => $cashier->admin_id ?? 'ADMIN',
                'discount_type' => $discountType,
                'payment_method' => $paymentMethod,
                'items_count' => $itemsCount,
                'subtotal' => $subtotal,
                'vatable_sales' => $vatableSales,
                'vat_amount' => $vatAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'cash_tendered' => $cashTendered,
                'change_amount' => $changeAmount,
                'transacted_at' => now(),
            ]);

            $transaction->items()->createMany($lineSnapshots);

            return $transaction->load('items');
        });
    }
}

<?php

namespace App\Traits;

use App\Enums\CustomerDiscountType;
use App\Enums\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Collection;

trait FormatsTransactionPayload
{
    /**
     * Format a single transaction line item for frontend consumption.
     *
     * @return array<string, mixed>
     */
    protected function formatTransactionItem(TransactionItem $item): array
    {
        return [
            'id' => $item->medicine_id ?? $item->id,
            'itemId' => $item->id,
            'medicineId' => $item->medicine_id,
            'sku' => $item->medicine_sku,
            'name' => $item->medicine_name,
            'genericName' => $item->medicine_generic_name,
            'dosage' => $item->medicine_dosage,
            'category' => $item->medicine_category,
            'unit' => $item->medicine_unit,
            'requiresPrescription' => (bool) $item->requires_prescription,
            'price' => (float) $item->unit_price,
            'quantity' => (int) $item->quantity,
            'lineTotal' => (float) $item->line_total,
        ];
    }

    /**
     * Format a transaction (including its line items) for frontend consumption.
     * Compatible with both the Transactions table and PosReceiptModal.
     *
     * @return array<string, mixed>
     */
    protected function formatTransaction(Transaction $transaction): array
    {
        /** @var Collection<int, TransactionItem> $items */
        $items = $transaction->relationLoaded('items')
            ? $transaction->items
            : $transaction->items()->get();

        $discountType = $transaction->discount_type instanceof CustomerDiscountType
            ? $transaction->discount_type->value
            : (string) $transaction->discount_type;

        $paymentMethod = $transaction->payment_method instanceof PaymentMethod
            ? $transaction->payment_method->value
            : (string) $transaction->payment_method;

        $transactedAt = $transaction->transacted_at ?? $transaction->created_at;

        return [
            'id' => $transaction->id,
            'referenceNo' => $transaction->reference_no,
            'completedAt' => $transactedAt ? $transactedAt->format('M d, Y, h:i A') : '',
            'transactedAtIso' => $transactedAt ? $transactedAt->toIso8601String() : '',
            'transactedDate' => $transactedAt ? $transactedAt->format('Y-m-d') : '',
            'cashierName' => $transaction->cashier_name,
            'cashierAdminId' => $transaction->cashier_admin_id,
            'discountType' => $discountType,
            'paymentMethod' => $paymentMethod,
            'itemsCount' => (int) $transaction->items_count,
            'items' => $items->map(fn (TransactionItem $item) => $this->formatTransactionItem($item))->values()->all(),
            'subtotal' => (float) $transaction->subtotal,
            'vatableSales' => (float) $transaction->vatable_sales,
            'vatAmount' => (float) $transaction->vat_amount,
            'discountAmount' => (float) $transaction->discount_amount,
            'total' => (float) $transaction->total_amount,
            'cashTendered' => (float) $transaction->cash_tendered,
            'changeAmount' => (float) $transaction->change_amount,
        ];
    }

    /**
     * Format a collection of transactions for frontend consumption.
     *
     * @param  Collection<int, Transaction>  $transactions
     * @return Collection<int, array<string, mixed>>
     */
    protected function formatTransactionCollection(Collection $transactions): Collection
    {
        return $transactions
            ->map(fn (Transaction $transaction) => $this->formatTransaction($transaction))
            ->values();
    }
}

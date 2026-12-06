<?php

namespace App\Services;

use App\Models\Transaction;
use App\Traits\FormatsTransactionPayload;
use Illuminate\Support\Collection;

class TransactionService
{
    use FormatsTransactionPayload;

    /**
     * Fetch all recorded POS transactions with their line items, newest first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function listTransactions(): Collection
    {
        /** @var Collection<int, Transaction> $transactions */
        $transactions = Transaction::query()
            ->with('items')
            ->orderByDesc('transacted_at')
            ->orderByDesc('id')
            ->get();

        return $this->formatTransactionCollection($transactions);
    }

    /**
     * Compute high-level KPI metrics across recorded POS transactions.
     *
     * @return array<string, float|int>
     */
    public function getSummary(): array
    {
        $totalTransactions = Transaction::query()->count();
        $totalRevenue = round((float) Transaction::query()->sum('total_amount'), 2);
        $totalItemsSold = (int) Transaction::query()->sum('items_count');

        $todayQuery = Transaction::query()->whereDate('transacted_at', now()->toDateString());
        $todayTransactions = (clone $todayQuery)->count();
        $todayRevenue = round((float) (clone $todayQuery)->sum('total_amount'), 2);

        $averageOrderValue = $totalTransactions > 0
            ? round($totalRevenue / $totalTransactions, 2)
            : 0.0;

        return [
            'totalTransactions' => $totalTransactions,
            'totalRevenue' => $totalRevenue,
            'todayTransactions' => $todayTransactions,
            'todayRevenue' => $todayRevenue,
            'averageOrderValue' => $averageOrderValue,
            'totalItemsSold' => $totalItemsSold,
        ];
    }

    /**
     * Generate the next daily sequential reference number (e.g. PD-20261206-001).
     */
    public function generateNextReferenceNo(bool $lock = false): string
    {
        $prefix = sprintf('PD-%s-', now()->format('Ymd'));

        $query = Transaction::query()
            ->where('reference_no', 'like', $prefix.'%')
            ->orderByDesc('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        $latestRef = $query->value('reference_no');
        $nextSequence = 1;

        if (is_string($latestRef) && str_starts_with($latestRef, $prefix)) {
            $suffix = substr($latestRef, strlen($prefix));
            if (ctype_digit($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        return sprintf('%s%03d', $prefix, $nextSequence);
    }

    /**
     * Format a single transaction for frontend receipts or Inertia props.
     *
     * @return array<string, mixed>
     */
    public function formatForFrontend(Transaction $transaction): array
    {
        return $this->formatTransaction($transaction);
    }
}

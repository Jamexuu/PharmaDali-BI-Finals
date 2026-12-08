<?php

namespace App\Services;

use App\Models\Transaction;
use App\Repositories\TransactionRepository;
use App\Traits\FormatsTransactionPayload;
use Illuminate\Support\Collection;

class TransactionService
{
    use FormatsTransactionPayload;

    public function __construct(
        private readonly TransactionRepository $transactionRepository,
    ) {}

    /**
     * Fetch all recorded POS transactions with their line items, newest first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function listTransactions(): Collection
    {
        return $this->formatTransactionCollection(
            $this->transactionRepository->allWithItemsLatestFirst()
        );
    }

    /**
     * Compute high-level KPI metrics across recorded POS transactions.
     *
     * @return array<string, float|int>
     */
    public function getSummary(): array
    {
        $now = now();
        $metrics = $this->transactionRepository->getSummaryMetrics(
            $now->copy()->startOfDay(),
            $now->copy()->endOfDay(),
        );

        $totalTransactions = $metrics['total_transactions'];
        $totalRevenue = $metrics['total_revenue'];
        $averageOrderValue = $totalTransactions > 0
            ? round($totalRevenue / $totalTransactions, 2)
            : 0.0;

        return [
            'totalTransactions' => $totalTransactions,
            'totalRevenue' => $totalRevenue,
            'todayTransactions' => $metrics['today_transactions'],
            'todayRevenue' => $metrics['today_revenue'],
            'averageOrderValue' => $averageOrderValue,
            'totalItemsSold' => $metrics['total_items_sold'],
        ];
    }

    /**
     * Generate the next daily sequential reference number (e.g. PD-20261206-001).
     */
    public function generateNextReferenceNo(bool $lock = false): string
    {
        $prefix = sprintf('PD-%s-', now()->format('Ymd'));
        $latestRef = $this->transactionRepository->latestReferenceNoForPrefix($prefix, $lock);
        $nextSequence = 1;

        if ($latestRef !== null && str_starts_with($latestRef, $prefix)) {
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

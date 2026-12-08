<?php

namespace App\Repositories;

use App\Models\Transaction;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class TransactionRepository
{
    /**
     * Fetch all transactions eager-loaded with their line items, newest first.
     *
     * @return Collection<int, Transaction>
     */
    public function allWithItemsLatestFirst(): Collection
    {
        return Transaction::query()
            ->with('items')
            ->orderByDesc('transacted_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Compute aggregate KPI metrics across all transactions and the given day window in a single query.
     *
     * @return array{
     *     total_transactions: int,
     *     total_revenue: float,
     *     total_items_sold: int,
     *     today_transactions: int,
     *     today_revenue: float
     * }
     */
    public function getSummaryMetrics(CarbonInterface $startOfDay, CarbonInterface $endOfDay): array
    {
        $start = $startOfDay->toDateTimeString();
        $end = $endOfDay->toDateTimeString();

        $row = Transaction::query()
            ->selectRaw(
                'COUNT(*) AS total_transactions,
                COALESCE(SUM(total_amount), 0) AS total_revenue,
                COALESCE(SUM(items_count), 0) AS total_items_sold,
                COALESCE(SUM(CASE WHEN transacted_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS today_transactions,
                COALESCE(SUM(CASE WHEN transacted_at BETWEEN ? AND ? THEN total_amount ELSE 0 END), 0) AS today_revenue',
                [$start, $end, $start, $end]
            )
            ->toBase()
            ->first();

        return [
            'total_transactions' => (int) ($row->total_transactions ?? 0),
            'total_revenue' => round((float) ($row->total_revenue ?? 0.0), 2),
            'total_items_sold' => (int) ($row->total_items_sold ?? 0),
            'today_transactions' => (int) ($row->today_transactions ?? 0),
            'today_revenue' => round((float) ($row->today_revenue ?? 0.0), 2),
        ];
    }

    /**
     * Fetch the highest reference number matching a daily prefix, immune to ID ordering and digit rollover.
     */
    public function latestReferenceNoForPrefix(string $prefix, bool $lock = false): ?string
    {
        $query = Transaction::query()
            ->where('reference_no', 'like', $prefix.'%')
            ->orderByRaw('LENGTH(reference_no) DESC')
            ->orderByDesc('reference_no');

        if ($lock) {
            $query->lockForUpdate();
        }

        $value = $query->value('reference_no');

        return is_string($value) ? $value : null;
    }

    /**
     * Persist a new transaction and its normalized line-item snapshots.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $lineSnapshots
     */
    public function createWithItems(array $attributes, array $lineSnapshots): Transaction
    {
        $transaction = Transaction::query()->create($attributes);
        $transaction->items()->createMany($lineSnapshots);

        return $transaction->load('items');
    }
}

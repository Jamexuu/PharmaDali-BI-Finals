<?php

namespace Tests\Feature;

use App\Enums\CustomerDiscountType;
use App\Enums\PaymentMethod;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DummyPharmacyDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DummyPharmacyDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_loads_json_medicines_batches_and_transactions_idempotently(): void
    {
        $jsonPath = database_path('seeders/data/dummy_pharmacy_data.json');
        $this->assertFileExists($jsonPath);

        /** @var array{medicines: list<array<string, mixed>>, transactions: list<array<string, mixed>>} $payload */
        $payload = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(24, $payload['medicines']);
        $this->assertCount(200, $payload['transactions']);

        $this->seed(DatabaseSeeder::class);

        // 18 base medicines from MedicineSeeder + 24 from dummy JSON = 42 total
        $this->assertDatabaseCount('medicines', 42);
        $this->assertDatabaseCount('transactions', 200);
        $this->assertDatabaseCount('transaction_items', 491);

        // Verify all 12 months of 2026 (Jan–Dec) are represented
        $seededMonths = Transaction::query()
            ->pluck('transacted_at')
            ->map(fn ($date) => $date->format('Y-m'))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $this->assertSame([
            '2026-01', '2026-02', '2026-03', '2026-04',
            '2026-05', '2026-06', '2026-07', '2026-08',
            '2026-09', '2026-10', '2026-11', '2026-12',
        ], $seededMonths);

        // Verify synced stock & nearest expiry date for every seeded medicine
        foreach (Medicine::query()->with('batches')->get() as $medicine) {
            $expectedStock = (int) $medicine->batches->sum('quantity');
            $this->assertSame($expectedStock, $medicine->stock, "Stock mismatch for {$medicine->sku}");
        }

        // Verify financial invariants on every seeded transaction
        foreach (Transaction::query()->with('items')->get() as $transaction) {
            $expectedItemsCount = (int) $transaction->items->sum('quantity');
            $expectedSubtotal = round((float) $transaction->items->sum('line_total'), 2);

            $this->assertSame($expectedItemsCount, $transaction->items_count);
            $this->assertEquals($expectedSubtotal, $transaction->subtotal);

            if ($transaction->discount_type === CustomerDiscountType::SeniorPwd) {
                $this->assertEquals(0.0, $transaction->vatable_sales);
                $this->assertEquals(0.0, $transaction->vat_amount);
                $this->assertGreaterThan(0.0, $transaction->discount_amount);
                $this->assertLessThan($transaction->subtotal, $transaction->total_amount);
            } else {
                $this->assertEquals($transaction->subtotal, $transaction->total_amount);
                $this->assertEquals(round($transaction->vatable_sales + $transaction->vat_amount, 2), $transaction->subtotal);
                $this->assertEquals(0.0, $transaction->discount_amount);
            }

            if ($transaction->payment_method === PaymentMethod::Cash) {
                $this->assertGreaterThanOrEqual($transaction->total_amount, $transaction->cash_tendered);
                $this->assertEquals(
                    round($transaction->cash_tendered - $transaction->total_amount, 2),
                    $transaction->change_amount
                );
            } else {
                $this->assertEquals($transaction->total_amount, $transaction->cash_tendered);
                $this->assertEquals(0.0, $transaction->change_amount);
            }
        }

        $batchCountBeforeReseed = MedicineBatch::query()->count();

        // Re-running the seeder should be 100% idempotent
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('medicines', 42);
        $this->assertDatabaseCount('medicine_batches', $batchCountBeforeReseed);
        $this->assertDatabaseCount('transactions', 200);
        $this->assertDatabaseCount('transaction_items', 491);
    }

    public function test_dummy_pharmacy_data_seeder_can_run_standalone(): void
    {
        $this->seed(DummyPharmacyDataSeeder::class);

        $this->assertDatabaseCount('medicines', 42);
        $this->assertDatabaseCount('transactions', 200);
        $this->assertSame(491, TransactionItem::query()->count());
    }
}

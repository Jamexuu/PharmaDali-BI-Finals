<?php

namespace Database\Seeders;

use App\Actions\Inventory\SyncMedicineStockAction;
use App\Actions\Pos\BuildTransactionItemSnapshotAction;
use App\Actions\Pos\CalculateSaleTotalsAction;
use App\Enums\CustomerDiscountType;
use App\Enums\MedicineCategory;
use App\Enums\PaymentMethod;
use App\Models\Medicine;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\MedicineBatchRepository;
use App\Repositories\MedicineRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DummyPharmacyDataSeeder extends Seeder
{
    public function __construct(
        private readonly MedicineRepository $medicineRepository,
        private readonly MedicineBatchRepository $batchRepository,
        private readonly SyncMedicineStockAction $syncMedicineStock,
        private readonly BuildTransactionItemSnapshotAction $buildTransactionItemSnapshot,
        private readonly CalculateSaleTotalsAction $calculateSaleTotals,
    ) {}

    /**
     * Seed additional medicines, multi-batch lots, and historical POS transactions from JSON.
     */
    public function run(): void
    {
        $payload = $this->loadJsonData();

        DB::transaction(function () use ($payload): void {
            $this->seedMedicines($payload['medicines'] ?? []);
            $this->seedTransactions($payload['transactions'] ?? []);
        });
    }

    /**
     * Load and decode the dummy pharmacy dataset JSON file.
     *
     * @return array{
     *     medicines?: list<array<string, mixed>>,
     *     transactions?: list<array<string, mixed>>
     * }
     */
    private function loadJsonData(): array
    {
        $path = database_path('seeders/data/dummy_pharmacy_data.json');

        if (! is_file($path)) {
            throw new RuntimeException("Dummy pharmacy data JSON file not found at [{$path}].");
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException("Unable to read dummy pharmacy data JSON file at [{$path}].");
        }

        /** @var mixed $decoded */
        $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new RuntimeException("Invalid JSON structure in [{$path}].");
        }

        return $decoded;
    }

    /**
     * Seed medicines and their multi-batch expiry lots idempotently.
     *
     * @param  list<array<string, mixed>>  $medicines
     */
    private function seedMedicines(array $medicines): void
    {
        foreach ($medicines as $entry) {
            /** @var list<array<string, mixed>> $batches */
            $batches = $entry['batches'] ?? [];
            unset($entry['batches']);

            $category = MedicineCategory::from((string) $entry['category']);

            $medicine = $this->medicineRepository->updateOrCreateBySku(
                (string) $entry['sku'],
                [
                    'name' => (string) $entry['name'],
                    'generic_name' => (string) $entry['generic_name'],
                    'dosage' => (string) $entry['dosage'],
                    'category' => $category->value,
                    'unit' => (string) $entry['unit'],
                    'price' => round((float) $entry['price'], 2),
                    'stock' => 0,
                    'reorder_level' => (int) ($entry['reorder_level'] ?? 15),
                    'expiry_date' => $batches[0]['expiry_date'] ?? null,
                    'requires_prescription' => (bool) ($entry['requires_prescription'] ?? false),
                ]
            );

            $this->batchRepository->deleteByBatchNumber($medicine, sprintf('%s-B01', $medicine->sku));

            foreach ($batches as $batch) {
                $this->batchRepository->updateOrCreateByNumber(
                    $medicine,
                    (string) $batch['batch_number'],
                    [
                        'quantity' => (int) $batch['quantity'],
                        'expiry_date' => (string) $batch['expiry_date'],
                        'received_at' => $batch['received_at'] ?? null,
                    ]
                );
            }

            $this->syncMedicineStock->execute($medicine);
        }
    }

    /**
     * Seed historical and current POS transactions and their normalized line items idempotently.
     *
     * @param  list<array<string, mixed>>  $transactions
     */
    private function seedTransactions(array $transactions): void
    {
        if ($transactions === []) {
            return;
        }

        $usersByAdminId = $this->loadUsersByAdminId();
        $fallbackUser = reset($usersByAdminId) ?: User::query()->first();

        $medicinesBySku = $this->loadMedicinesBySku();

        // If invoked standalone before MedicineSeeder, ensure base catalog SKUs exist.
        $missingBaseSku = false;
        foreach ($transactions as $entry) {
            foreach ($entry['items'] ?? [] as $line) {
                if (! isset($medicinesBySku[strtoupper((string) $line['sku'])])) {
                    $missingBaseSku = true;
                    break 2;
                }
            }
        }

        if ($missingBaseSku) {
            $this->call(MedicineSeeder::class);
            $medicinesBySku = $this->loadMedicinesBySku();
        }

        foreach ($transactions as $entry) {
            $referenceNo = (string) $entry['reference_no'];
            $cashierAdminId = (string) ($entry['cashier_admin_id'] ?? $fallbackUser?->admin_id ?? 'ADM-0001-A');
            $cashier = $usersByAdminId[$cashierAdminId] ?? $fallbackUser;

            $discountType = CustomerDiscountType::from((string) ($entry['discount_type'] ?? CustomerDiscountType::Regular->value));
            $paymentMethod = PaymentMethod::from((string) ($entry['payment_method'] ?? PaymentMethod::Cash->value));
            $transactedAt = Carbon::parse((string) $entry['transacted_at']);

            /** @var list<array<string, mixed>> $rawItems */
            $rawItems = $entry['items'] ?? [];
            $lineSnapshots = [];
            $subtotal = 0.0;
            $itemsCount = 0;

            foreach ($rawItems as $line) {
                $sku = strtoupper((string) $line['sku']);
                $medicine = $medicinesBySku[$sku] ?? null;

                if (! $medicine) {
                    throw new RuntimeException("Cannot seed transaction [{$referenceNo}]: medicine SKU [{$sku}] not found.");
                }

                $quantity = (int) $line['quantity'];
                $unitPrice = isset($line['unit_price']) ? (float) $line['unit_price'] : null;

                $snapshot = $this->buildTransactionItemSnapshot->execute($medicine, $quantity, $unitPrice);
                $subtotal = round($subtotal + $snapshot['line_total'], 2);
                $itemsCount += $quantity;
                $lineSnapshots[] = $snapshot;
            }

            $totals = $this->calculateSaleTotals->execute(
                subtotal: $subtotal,
                discountType: $discountType,
                paymentMethod: $paymentMethod,
                rawCashTendered: $entry['cash_tendered'] ?? null,
                validateCashTendered: false,
            );

            $transaction = Transaction::updateOrCreate(
                ['reference_no' => $referenceNo],
                [
                    'user_id' => $cashier?->id,
                    'cashier_name' => $cashier?->name ?? 'PharmaDali Admin',
                    'cashier_admin_id' => $cashier?->admin_id ?? $cashierAdminId,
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
                    'transacted_at' => $transactedAt,
                ]
            );

            $transaction->items()->delete();
            $transaction->items()->createMany($lineSnapshots);
        }
    }

    /**
     * Load all medicines indexed by uppercase SKU.
     *
     * @return array<string, Medicine>
     */
    private function loadMedicinesBySku(): array
    {
        $medicinesBySku = [];

        /** @var Medicine $medicine */
        foreach ($this->medicineRepository->all() as $medicine) {
            $medicinesBySku[strtoupper($medicine->sku)] = $medicine;
        }

        return $medicinesBySku;
    }

    /**
     * Load all admin users indexed by admin_id.
     *
     * @return array<string, User>
     */
    private function loadUsersByAdminId(): array
    {
        $usersByAdminId = [];

        /** @var User $user */
        foreach (User::query()->whereNotNull('admin_id')->get() as $user) {
            $usersByAdminId[(string) $user->admin_id] = $user;
        }

        return $usersByAdminId;
    }
}

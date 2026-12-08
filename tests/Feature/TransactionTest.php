<?php

namespace Tests\Feature;

use App\Enums\CustomerDiscountType;
use App\Enums\PaymentMethod;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BatchStockService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_transactions(): void
    {
        $this->get('/transactions')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_view_transactions_page(): void
    {
        $user = User::factory()->create();
        Transaction::factory()->count(2)->create([
            'user_id' => $user->id,
            'cashier_name' => $user->name,
            'cashier_admin_id' => $user->admin_id,
        ]);

        $this->actingAs($user)
            ->get('/transactions')
            ->assertStatus(200);
    }

    public function test_pos_checkout_persists_regular_cash_transaction_and_normalized_items(): void
    {
        $user = User::factory()->create([
            'name' => 'Maria Santos',
            'admin_id' => 'ADM-0002-B',
        ]);

        $medA = Medicine::factory()->create([
            'sku' => 'PD-TX-001',
            'name' => 'Biogesic',
            'generic_name' => 'Paracetamol',
            'dosage' => '500mg',
            'price' => 56.00,
            'stock' => 0,
        ]);
        MedicineBatch::factory()->create([
            'medicine_id' => $medA->id,
            'batch_number' => 'TX-A-01',
            'quantity' => 20,
            'expiry_date' => '2027-06-01',
        ]);
        app(BatchStockService::class)->syncMedicineFromBatches($medA);

        $medB = Medicine::factory()->create([
            'sku' => 'PD-TX-002',
            'name' => 'Neozep',
            'generic_name' => 'Phenylephrine',
            'dosage' => '10mg',
            'price' => 28.00,
            'stock' => 0,
        ]);
        MedicineBatch::factory()->create([
            'medicine_id' => $medB->id,
            'batch_number' => 'TX-B-01',
            'quantity' => 15,
            'expiry_date' => '2027-07-01',
        ]);
        app(BatchStockService::class)->syncMedicineFromBatches($medB);

        $response = $this->actingAs($user)
            ->from('/pos')
            ->post('/pos/checkout', [
                'items' => [
                    ['id' => $medA->id, 'quantity' => 2],
                    ['id' => $medB->id, 'quantity' => 1],
                ],
                'discount_type' => 'regular',
                'payment_method' => 'cash',
                'cash_tendered' => 200,
            ]);

        $response->assertRedirect('/pos');
        $response->assertSessionHas('completedSale');

        $transaction = Transaction::query()->with('items')->first();
        $this->assertNotNull($transaction);
        $this->assertEquals(sprintf('PD-%s-001', now()->format('Ymd')), $transaction->reference_no);
        $this->assertEquals($user->id, $transaction->user_id);
        $this->assertEquals('Maria Santos', $transaction->cashier_name);
        $this->assertEquals('ADM-0002-B', $transaction->cashier_admin_id);
        $this->assertEquals(CustomerDiscountType::Regular, $transaction->discount_type);
        $this->assertEquals(PaymentMethod::Cash, $transaction->payment_method);
        $this->assertEquals(3, $transaction->items_count);
        $this->assertEquals(140.00, $transaction->subtotal);
        $this->assertEquals(125.00, $transaction->vatable_sales);
        $this->assertEquals(15.00, $transaction->vat_amount);
        $this->assertEquals(0.00, $transaction->discount_amount);
        $this->assertEquals(140.00, $transaction->total_amount);
        $this->assertEquals(200.00, $transaction->cash_tendered);
        $this->assertEquals(60.00, $transaction->change_amount);

        $this->assertCount(2, $transaction->items);
        $firstItem = $transaction->items->firstWhere('medicine_id', $medA->id);
        $this->assertNotNull($firstItem);
        $this->assertEquals('PD-TX-001', $firstItem->medicine_sku);
        $this->assertEquals('Biogesic', $firstItem->medicine_name);
        $this->assertEquals(56.00, $firstItem->unit_price);
        $this->assertEquals(2, $firstItem->quantity);
        $this->assertEquals(112.00, $firstItem->line_total);

        // Second checkout increments daily reference sequence
        $this->actingAs($user)
            ->from('/pos')
            ->post('/pos/checkout', [
                'items' => [
                    ['id' => $medB->id, 'quantity' => 1],
                ],
                'discount_type' => 'regular',
                'payment_method' => 'gcash',
            ])
            ->assertRedirect('/pos');

        $secondTransaction = Transaction::query()->latest('id')->first();
        $this->assertNotNull($secondTransaction);
        $this->assertEquals(sprintf('PD-%s-002', now()->format('Ymd')), $secondTransaction->reference_no);
        $this->assertEquals(PaymentMethod::Gcash, $secondTransaction->payment_method);
        $this->assertEquals(28.00, $secondTransaction->cash_tendered);
        $this->assertEquals(0.00, $secondTransaction->change_amount);
    }

    public function test_pos_checkout_calculates_senior_pwd_vat_exempt_discount(): void
    {
        $user = User::factory()->create();
        $medicine = Medicine::factory()->create([
            'price' => 112.00,
            'stock' => 0,
        ]);
        MedicineBatch::factory()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'SP-01',
            'quantity' => 10,
            'expiry_date' => '2027-09-01',
        ]);
        app(BatchStockService::class)->syncMedicineFromBatches($medicine);

        $this->actingAs($user)
            ->from('/pos')
            ->post('/pos/checkout', [
                'items' => [
                    ['id' => $medicine->id, 'quantity' => 1],
                ],
                'discount_type' => 'senior_pwd',
                'payment_method' => 'card',
            ])
            ->assertRedirect('/pos');

        $transaction = Transaction::query()->firstOrFail();
        $this->assertEquals(CustomerDiscountType::SeniorPwd, $transaction->discount_type);
        $this->assertEquals(PaymentMethod::Card, $transaction->payment_method);
        $this->assertEquals(112.00, $transaction->subtotal);
        $this->assertEquals(0.00, $transaction->vatable_sales);
        $this->assertEquals(0.00, $transaction->vat_amount);
        $this->assertEquals(20.00, $transaction->discount_amount);
        $this->assertEquals(80.00, $transaction->total_amount);
        $this->assertEquals(80.00, $transaction->cash_tendered);
        $this->assertEquals(0.00, $transaction->change_amount);
    }

    public function test_pos_checkout_rejects_insufficient_cash_and_rolls_back_stock(): void
    {
        $user = User::factory()->create();
        $medicine = Medicine::factory()->create([
            'price' => 100.00,
            'stock' => 0,
        ]);
        $batch = MedicineBatch::factory()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'RB-01',
            'quantity' => 10,
            'expiry_date' => '2027-10-01',
        ]);
        app(BatchStockService::class)->syncMedicineFromBatches($medicine);

        $this->actingAs($user)
            ->from('/pos')
            ->post('/pos/checkout', [
                'items' => [
                    ['id' => $medicine->id, 'quantity' => 2],
                ],
                'discount_type' => 'regular',
                'payment_method' => 'cash',
                'cash_tendered' => 150.00,
            ])
            ->assertSessionHasErrors('cash_tendered');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_items', 0);
        $this->assertEquals(10, $batch->fresh()->quantity);
        $this->assertEquals(10, $medicine->fresh()->stock);
    }

    public function test_deleting_medicine_preserves_historical_transaction_item_snapshots(): void
    {
        $user = User::factory()->create();
        $medicine = Medicine::factory()->create([
            'sku' => 'PD-KEEP-01',
            'name' => 'Legacy Med',
            'price' => 45.00,
            'stock' => 0,
        ]);
        MedicineBatch::factory()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'KEEP-01',
            'quantity' => 5,
            'expiry_date' => '2027-11-01',
        ]);
        app(BatchStockService::class)->syncMedicineFromBatches($medicine);

        $this->actingAs($user)
            ->from('/pos')
            ->post('/pos/checkout', [
                'items' => [
                    ['id' => $medicine->id, 'quantity' => 2],
                ],
                'discount_type' => 'regular',
                'payment_method' => 'cash',
                'cash_tendered' => 100.00,
            ])
            ->assertRedirect('/pos');

        $this->actingAs($user)
            ->delete("/inventory/{$medicine->id}")
            ->assertRedirect('/inventory');

        $this->assertDatabaseMissing('medicines', ['id' => $medicine->id]);
        $this->assertDatabaseHas('transaction_items', [
            'medicine_id' => null,
            'medicine_sku' => 'PD-KEEP-01',
            'medicine_name' => 'Legacy Med',
            'quantity' => 2,
            'line_total' => 90.00,
        ]);
    }

    public function test_pos_checkout_merges_duplicate_medicine_ids_in_deterministic_order(): void
    {
        $user = User::factory()->create();

        $medA = Medicine::factory()->create(['price' => 20.00, 'stock' => 0]);
        $medB = Medicine::factory()->create(['price' => 15.00, 'stock' => 0]);

        MedicineBatch::factory()->create([
            'medicine_id' => $medA->id,
            'batch_number' => 'DUP-A-01',
            'quantity' => 10,
            'expiry_date' => now()->addMonths(6)->toDateString(),
        ]);
        MedicineBatch::factory()->create([
            'medicine_id' => $medB->id,
            'batch_number' => 'DUP-B-01',
            'quantity' => 10,
            'expiry_date' => now()->addMonths(6)->toDateString(),
        ]);

        app(BatchStockService::class)->syncMedicineFromBatches($medA);
        app(BatchStockService::class)->syncMedicineFromBatches($medB);

        $this->actingAs($user)
            ->from('/pos')
            ->post('/pos/checkout', [
                'items' => [
                    ['id' => $medB->id, 'quantity' => 1],
                    ['id' => $medA->id, 'quantity' => 2],
                    ['id' => $medB->id, 'quantity' => 3],
                ],
                'discount_type' => 'regular',
                'payment_method' => 'cash',
                'cash_tendered' => 100.00,
            ])
            ->assertRedirect('/pos');

        $transaction = Transaction::query()->with('items')->firstOrFail();
        $this->assertSame(6, $transaction->items_count);
        $this->assertEquals(100.00, $transaction->subtotal);
        $this->assertCount(2, $transaction->items);
        $this->assertSame(8, $medA->fresh()->stock);
        $this->assertSame(6, $medB->fresh()->stock);
    }

    public function test_transaction_summary_and_reference_sequence_handle_edge_cases(): void
    {
        $user = User::factory()->create();
        $todayPrefix = sprintf('PD-%s-', now()->format('Ymd'));

        // Historical transaction from 2 days ago
        Transaction::factory()->create([
            'reference_no' => sprintf('PD-%s-001', now()->subDays(2)->format('Ymd')),
            'user_id' => $user->id,
            'items_count' => 2,
            'total_amount' => 150.00,
            'transacted_at' => now()->subDays(2),
        ]);

        // Higher sequence inserted BEFORE a lower sequence (tests LENGTH + lexicographical ordering over id)
        Transaction::factory()->create([
            'reference_no' => $todayPrefix.'999',
            'user_id' => $user->id,
            'items_count' => 3,
            'total_amount' => 300.00,
            'transacted_at' => now(),
        ]);

        Transaction::factory()->create([
            'reference_no' => $todayPrefix.'002',
            'user_id' => $user->id,
            'items_count' => 1,
            'total_amount' => 100.00,
            'transacted_at' => now(),
        ]);

        $service = app(TransactionService::class);

        $this->assertSame($todayPrefix.'1000', $service->generateNextReferenceNo());

        $summary = $service->getSummary();
        $this->assertSame(3, $summary['totalTransactions']);
        $this->assertEquals(550.00, $summary['totalRevenue']);
        $this->assertSame(2, $summary['todayTransactions']);
        $this->assertEquals(400.00, $summary['todayRevenue']);
        $this->assertSame(6, $summary['totalItemsSold']);
        $this->assertEquals(183.33, $summary['averageOrderValue']);
    }

    public function test_senior_pwd_discount_uses_deterministic_rounded_vat_exempt_base(): void
    {
        $user = User::factory()->create();
        $medicine = Medicine::factory()->create([
            'price' => 10.00,
            'stock' => 0,
        ]);
        MedicineBatch::factory()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'CENT-01',
            'quantity' => 5,
            'expiry_date' => now()->addMonths(6)->toDateString(),
        ]);
        app(BatchStockService::class)->syncMedicineFromBatches($medicine);

        $this->actingAs($user)
            ->from('/pos')
            ->post('/pos/checkout', [
                'items' => [
                    ['id' => $medicine->id, 'quantity' => 1],
                ],
                'discount_type' => 'senior_pwd',
                'payment_method' => 'cash',
                'cash_tendered' => 10.00,
            ])
            ->assertRedirect('/pos');

        // 10.00 / 1.12 = 8.92857... -> rounded VAT-exempt base = 8.93
        // 20% of 8.93 = 1.786 -> 1.79; total = 8.93 - 1.79 = 7.14
        $transaction = Transaction::query()->firstOrFail();
        $this->assertEquals(1.79, $transaction->discount_amount);
        $this->assertEquals(7.14, $transaction->total_amount);
        $this->assertEquals(2.86, $transaction->change_amount);
    }
}

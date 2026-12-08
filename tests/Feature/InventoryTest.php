<?php

namespace Tests\Feature;

use App\Enums\MedicineCategory;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\User;
use App\Services\BatchStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_inventory(): void
    {
        $this->get('/inventory')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_view_inventory(): void
    {
        $user = User::factory()->create();
        Medicine::factory()->count(3)->create();

        $this->actingAs($user)
            ->get('/inventory')
            ->assertStatus(200);
    }

    public function test_authenticated_users_can_create_medicine_with_initial_batch_and_update_metadata(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/inventory', [
                'sku' => 'pd-tst-100',
                'name' => 'Test Med',
                'generic_name' => 'Paracetamol',
                'dosage' => '500mg',
                'category' => 'Pain Relief',
                'unit' => 'tab',
                'price' => 12.50,
                'stock' => 50,
                'reorder_level' => 10,
                'batch_number' => 'tst-2026-a',
                'expiry_date' => '2027-12-31',
                'requires_prescription' => false,
            ])
            ->assertRedirect('/inventory');

        $medicine = Medicine::where('sku', 'PD-TST-100')->first();
        $this->assertNotNull($medicine);
        $this->assertEquals(50, $medicine->stock);
        $this->assertCount(1, $medicine->batches);
        $this->assertEquals('TST-2026-A', $medicine->batches->first()->batch_number);

        $this->actingAs($user)
            ->put("/inventory/{$medicine->id}", [
                'sku' => 'PD-TST-100',
                'name' => 'Test Med Updated',
                'generic_name' => 'Paracetamol',
                'dosage' => '500mg',
                'category' => 'Pain Relief',
                'unit' => 'tab',
                'price' => 15.00,
                'reorder_level' => 15,
                'requires_prescription' => true,
            ])
            ->assertRedirect('/inventory');

        $medicine->refresh();
        $this->assertEquals('Test Med Updated', $medicine->name);
        $this->assertEquals(MedicineCategory::PainRelief, $medicine->category);
        $this->assertEquals(50, $medicine->stock);
        $this->assertTrue($medicine->requires_prescription);
    }

    public function test_authenticated_users_can_add_update_and_delete_batches_with_different_expiry_dates(): void
    {
        $user = User::factory()->create();
        $medicine = Medicine::factory()->create(['stock' => 0]);

        $this->actingAs($user)
            ->post("/inventory/{$medicine->id}/batches", [
                'batch_number' => 'lot-2027-late',
                'quantity' => 40,
                'expiry_date' => '2027-11-30',
            ])
            ->assertRedirect('/inventory');

        $this->actingAs($user)
            ->post("/inventory/{$medicine->id}/batches", [
                'batch_number' => 'lot-2027-early',
                'quantity' => 25,
                'expiry_date' => '2027-02-15',
            ])
            ->assertRedirect('/inventory');

        $medicine->refresh();
        $this->assertEquals(65, $medicine->stock);
        $this->assertEquals('2027-02-15', $medicine->expiry_date?->format('Y-m-d'));

        $earlyBatch = $medicine->batches()->where('batch_number', 'LOT-2027-EARLY')->firstOrFail();

        $this->actingAs($user)
            ->patch("/inventory/{$medicine->id}/batches/{$earlyBatch->id}", [
                'batch_number' => 'LOT-2027-EARLY',
                'quantity' => 30,
                'expiry_date' => '2027-02-15',
            ])
            ->assertRedirect('/inventory');

        $this->assertEquals(70, $medicine->fresh()->stock);

        $this->actingAs($user)
            ->delete("/inventory/{$medicine->id}/batches/{$earlyBatch->id}")
            ->assertRedirect('/inventory');

        $medicine->refresh();
        $this->assertEquals(40, $medicine->stock);
        $this->assertEquals('2027-11-30', $medicine->expiry_date?->format('Y-m-d'));
    }

    public function test_pos_checkout_deducts_batches_using_fefo_order(): void
    {
        $user = User::factory()->create();
        $medicine = Medicine::factory()->create(['stock' => 0]);

        $soonBatch = MedicineBatch::factory()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'FEFO-EARLY',
            'quantity' => 5,
            'expiry_date' => '2027-01-15',
        ]);

        $laterBatch = MedicineBatch::factory()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'FEFO-LATER',
            'quantity' => 20,
            'expiry_date' => '2027-10-15',
        ]);

        app(BatchStockService::class)->syncMedicineFromBatches($medicine);
        $this->assertEquals(25, $medicine->fresh()->stock);

        $this->actingAs($user)
            ->from('/pos')
            ->post('/pos/checkout', [
                'items' => [
                    ['id' => $medicine->id, 'quantity' => 8],
                ],
            ])
            ->assertRedirect('/pos');

        $this->assertEquals(0, $soonBatch->fresh()->quantity);
        $this->assertEquals(17, $laterBatch->fresh()->quantity);
        $medicine->refresh();
        $this->assertEquals(17, $medicine->stock);
        $this->assertEquals('2027-10-15', $medicine->expiry_date?->format('Y-m-d'));
    }

    public function test_stock_out_validates_batch_quantity_and_medicine_deletion_cascades(): void
    {
        $user = User::factory()->create();
        $medicine = Medicine::factory()->create(['stock' => 0]);
        $batch = MedicineBatch::factory()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'SINGLE-01',
            'quantity' => 10,
            'expiry_date' => '2027-08-01',
        ]);
        app(BatchStockService::class)->syncMedicineFromBatches($medicine);

        $this->actingAs($user)
            ->patch("/inventory/{$medicine->id}/stock", [
                'type' => 'out',
                'batch_id' => $batch->id,
                'quantity' => 15,
            ])
            ->assertSessionHasErrors('quantity');

        $this->actingAs($user)
            ->delete("/inventory/{$medicine->id}")
            ->assertRedirect('/inventory');

        $this->assertDatabaseMissing('medicines', ['id' => $medicine->id]);
        $this->assertDatabaseMissing('medicine_batches', ['id' => $batch->id]);
    }

    public function test_pos_checkout_skips_expired_batches_and_rejects_expired_only_stock(): void
    {
        $user = User::factory()->create();
        $medicine = Medicine::factory()->create(['stock' => 0]);

        $expiredBatch = MedicineBatch::factory()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'EXP-OLD-01',
            'quantity' => 10,
            'expiry_date' => now()->subDays(5)->toDateString(),
        ]);

        $validBatch = MedicineBatch::factory()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'VAL-NEW-01',
            'quantity' => 6,
            'expiry_date' => now()->addMonths(6)->toDateString(),
        ]);

        app(BatchStockService::class)->syncMedicineFromBatches($medicine);
        $this->assertEquals(16, $medicine->fresh()->stock);
        $this->assertEquals($validBatch->expiry_date?->format('Y-m-d'), $medicine->fresh()->expiry_date?->format('Y-m-d'));

        // Requesting 8 units should fail because only 6 non-expired units exist
        $this->actingAs($user)
            ->from('/pos')
            ->post('/pos/checkout', [
                'items' => [
                    ['id' => $medicine->id, 'quantity' => 8],
                ],
            ])
            ->assertSessionHasErrors('items');

        $this->assertEquals(10, $expiredBatch->fresh()->quantity);
        $this->assertEquals(6, $validBatch->fresh()->quantity);

        // Requesting 4 units should deduct strictly from the valid batch, leaving the expired batch untouched
        $this->actingAs($user)
            ->from('/pos')
            ->post('/pos/checkout', [
                'items' => [
                    ['id' => $medicine->id, 'quantity' => 4],
                ],
            ])
            ->assertRedirect('/pos');

        $this->assertEquals(10, $expiredBatch->fresh()->quantity);
        $this->assertEquals(2, $validBatch->fresh()->quantity);
        $this->assertEquals(12, $medicine->fresh()->stock);
    }

    public function test_inventory_stock_out_fefo_can_dispose_expired_batches(): void
    {
        $user = User::factory()->create();
        $medicine = Medicine::factory()->create(['stock' => 0]);

        $expiredBatch = MedicineBatch::factory()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'EXP-DISPOSE-01',
            'quantity' => 5,
            'expiry_date' => now()->subDays(2)->toDateString(),
        ]);

        app(BatchStockService::class)->syncMedicineFromBatches($medicine);

        $this->actingAs($user)
            ->patch("/inventory/{$medicine->id}/stock", [
                'type' => 'out',
                'quantity' => 5,
            ])
            ->assertRedirect('/inventory');

        $this->assertEquals(0, $expiredBatch->fresh()->quantity);
        $this->assertEquals(0, $medicine->fresh()->stock);
    }

    public function test_batch_routes_enforce_medicine_scope_and_stock_adjust_validates_batch_ownership(): void
    {
        $user = User::factory()->create();
        $medA = Medicine::factory()->create(['stock' => 0]);
        $medB = Medicine::factory()->create(['stock' => 0]);

        $batchB = MedicineBatch::factory()->create([
            'medicine_id' => $medB->id,
            'batch_number' => 'MEDB-01',
            'quantity' => 10,
            'expiry_date' => now()->addMonths(6)->toDateString(),
        ]);

        // Cross-medicine batch update & delete must 404 via scoped route bindings
        $this->actingAs($user)
            ->patch("/inventory/{$medA->id}/batches/{$batchB->id}", [
                'batch_number' => 'HIJACK-01',
                'quantity' => 1,
                'expiry_date' => now()->addYear()->toDateString(),
            ])
            ->assertNotFound();

        $this->actingAs($user)
            ->delete("/inventory/{$medA->id}/batches/{$batchB->id}")
            ->assertNotFound();

        // Cross-medicine batch_id in stock adjustment must fail validation (422 / session errors) instead of 404
        $this->actingAs($user)
            ->from('/inventory')
            ->patch("/inventory/{$medA->id}/stock", [
                'type' => 'out',
                'batch_id' => $batchB->id,
                'quantity' => 2,
            ])
            ->assertSessionHasErrors('batch_id');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->string('batch_number', 60);
            $table->unsignedInteger('quantity')->default(0);
            $table->date('expiry_date');
            $table->date('received_at')->nullable();
            $table->timestamps();

            $table->unique(['medicine_id', 'batch_number']);
            $table->index(['medicine_id', 'expiry_date']);
        });

        $now = now();
        $today = $now->toDateString();
        $defaultExpiry = $now->copy()->addYear()->toDateString();

        DB::table('medicines')
            ->orderBy('id')
            ->each(function (object $medicine) use ($now, $today, $defaultExpiry): void {
                if ((int) $medicine->stock <= 0) {
                    return;
                }

                DB::table('medicine_batches')->insert([
                    'medicine_id' => $medicine->id,
                    'batch_number' => sprintf('%s-B01', $medicine->sku),
                    'quantity' => (int) $medicine->stock,
                    'expiry_date' => $medicine->expiry_date ?? $defaultExpiry,
                    'received_at' => $today,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicine_batches');
    }
};

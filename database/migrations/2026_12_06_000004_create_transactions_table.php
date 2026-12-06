<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cashier_name');
            $table->string('cashier_admin_id', 30)->index();
            $table->string('discount_type', 20)->default('regular')->index();
            $table->string('payment_method', 20)->default('cash')->index();
            $table->unsignedInteger('items_count')->default(0);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('vatable_sales', 12, 2)->default(0);
            $table->decimal('vat_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('cash_tendered', 12, 2);
            $table->decimal('change_amount', 12, 2)->default(0);
            $table->timestamp('transacted_at')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};

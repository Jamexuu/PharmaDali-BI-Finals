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
        Schema::table('users', function (Blueprint $table) {
            $table->string('admin_id', 32)->nullable()->unique()->after('id');
        });

        DB::table('users')
            ->whereNull('admin_id')
            ->orderBy('id')
            ->each(function (object $user): void {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update([
                        'admin_id' => sprintf('ADM-%04d-A', $user->id),
                    ]);
            });

        Schema::table('users', function (Blueprint $table) {
            $table->string('admin_id', 32)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['admin_id']);
            $table->dropColumn('admin_id');
        });
    }
};

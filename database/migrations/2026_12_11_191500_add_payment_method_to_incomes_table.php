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
        if (Schema::hasTable('incomes') && !Schema::hasColumn('incomes', 'payment_method')) {
            Schema::table('incomes', function (Blueprint $table) {
                $afterCol = Schema::hasColumn('incomes', 'customer_id') ? 'customer_id' : 'amount';
                $table->string('payment_method')->nullable()->after($afterCol);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('incomes') && Schema::hasColumn('incomes', 'payment_method')) {
            Schema::table('incomes', function (Blueprint $table) {
                $table->dropColumn('payment_method');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vehicles')) {
            return;
        }

        $needPrice = !Schema::hasColumn('vehicles', 'purchase_price');
        $needYear  = !Schema::hasColumn('vehicles', 'purchase_year');

        if ($needPrice || $needYear) {
            Schema::table('vehicles', function (Blueprint $table) use ($needPrice, $needYear) {
                if ($needPrice) {
                    $table->decimal('purchase_price', 15, 2)->nullable()->after('year');
                }
                if ($needYear) {
                    $afterCol = $needPrice || Schema::hasColumn('vehicles', 'purchase_price') ? 'purchase_price' : 'year';
                    $table->unsignedSmallInteger('purchase_year')->nullable()->after($afterCol);
                }
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('vehicles')) {
            return;
        }

        $cols = array_values(array_filter([
            Schema::hasColumn('vehicles', 'purchase_price') ? 'purchase_price' : null,
            Schema::hasColumn('vehicles', 'purchase_year') ? 'purchase_year' : null,
        ]));

        if (!empty($cols)) {
            Schema::table('vehicles', function (Blueprint $table) use ($cols) {
                $table->dropColumn($cols);
            });
        }
    }
};

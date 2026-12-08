<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'gps_expiry_date')) {
                $table->date('gps_expiry_date')->nullable()->after('kir_expiry_date');
            }
            if (!Schema::hasColumn('expenses', 'prev_stnk_expiry_date')) {
                $table->date('prev_stnk_expiry_date')->nullable()->after('gps_expiry_date');
            }
            if (!Schema::hasColumn('expenses', 'prev_kir_expiry_date')) {
                $table->date('prev_kir_expiry_date')->nullable()->after('prev_stnk_expiry_date');
            }
            if (!Schema::hasColumn('expenses', 'prev_gps_expiry_date')) {
                $table->date('prev_gps_expiry_date')->nullable()->after('prev_kir_expiry_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $cols = array_filter([
                'gps_expiry_date',
                'prev_stnk_expiry_date',
                'prev_kir_expiry_date',
                'prev_gps_expiry_date',
            ], fn ($c) => Schema::hasColumn('expenses', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

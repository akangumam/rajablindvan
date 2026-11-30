<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('service_types', 'is_system')) {
            Schema::table('service_types', function (Blueprint $table) {
                $table->boolean('is_system')->default(false)->after('is_active');
            });
        }

        // Seed default system service type: Ganti Oli
        $existing = DB::table('service_types')
            ->whereRaw('LOWER(name) = ?', ['ganti oli'])
            ->first();

        if ($existing) {
            DB::table('service_types')->where('id', $existing->id)->update([
                'name'       => 'Ganti Oli',
                'is_active'  => true,
                'is_system'  => true,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('service_types')->insert([
                'name'        => 'Ganti Oli',
                'description' => 'System default service type untuk monitoring ganti oli',
                'is_active'   => true,
                'is_system'   => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('service_types', 'is_system')) {
            Schema::table('service_types', function (Blueprint $table) {
                $table->dropColumn('is_system');
            });
        }
    }
};

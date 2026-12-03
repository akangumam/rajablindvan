<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vehicles') && !Schema::hasColumn('vehicles', 'photo_path')) {
            Schema::table('vehicles', function (Blueprint $table) {
                $table->string('photo_path')->nullable()->after('barcode_path');
            });
        }

        if (Schema::hasTable('customers') && !Schema::hasColumn('customers', 'photo_path')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->string('photo_path')->nullable()->after('contact_number');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vehicles') && Schema::hasColumn('vehicles', 'photo_path')) {
            Schema::table('vehicles', function (Blueprint $table) {
                $table->dropColumn('photo_path');
            });
        }

        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'photo_path')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('photo_path');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'expense_items')) {
            Schema::table('expenses', function (Blueprint $table) {
                $afterCol = Schema::hasColumn('expenses', 'expense_type') ? 'expense_type' : 'category';
                $table->json('expense_items')->nullable()->after($afterCol);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'expense_items')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('expense_items');
            });
        }
    }
};

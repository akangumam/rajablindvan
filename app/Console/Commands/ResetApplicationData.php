<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ResetApplicationData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reset-data
                            {--transactions-only : Only clear transaction/history/order records, keep vehicles and customers}
                            {--dry-run : Preview table row counts without deleting anything}
                            {--force : Skip interactive confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Safely clear operational/fleet data for a fresh start while preserving users and system defaults';

    /**
     * Transactional and operational tables cleared in all modes.
     *
     * @var array<int, string>
     */
    private array $transactionTables = [
        'order_photos',
        'orders',
        'history_records',
        'maintenances',
        'expenses',
        'incomes',
        'fuel_fills',
        'reminders',
        'checklists',
        'trips',
        'rentals',
        'uploaded_files',
    ];

    /**
     * Fleet & customer master tables cleared unless --transactions-only is specified.
     *
     * @var array<int, string>
     */
    private array $fleetTables = [
        'vehicle_documents',
        'user_vehicles',
        'vehicles',
        'customers',
        'investors',
    ];

    /**
     * Public storage subdirectories holding transactional attachments/photos.
     *
     * @var array<int, string>
     */
    private array $transactionStorageDirs = [
        'order-handovers',
        'expenses',
        'incomes',
        'maintenances',
        'fuel-fills',
        'uploads',
    ];

    /**
     * Public storage subdirectories holding vehicle files/barcodes/documents.
     *
     * @var array<int, string>
     */
    private array $fleetStorageDirs = [
        'vehicles',
        'vehicle-documents',
        'barcodes',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $transactionsOnly = (bool) $this->option('transactions-only');
        $dryRun           = (bool) $this->option('dry-run');

        $targetTables = $transactionsOnly
            ? $this->transactionTables
            : array_merge($this->transactionTables, $this->fleetTables);

        $existingRows = [];
        foreach ($targetTables as $table) {
            if (Schema::hasTable($table)) {
                $existingRows[] = [$table, DB::table($table)->count()];
            }
        }

        $this->info($transactionsOnly
            ? 'Mode: TRANSACTIONS ONLY (vehicles, customers, users, and system settings are preserved)'
            : 'Mode: FULL OPERATIONAL RESET (clears transactions, vehicles, and customers; preserves users, locations, places, and system settings)');

        $this->table(['Table', 'Current Rows'], $existingRows);

        if ($dryRun) {
            $this->comment('Dry run enabled — no data or files were deleted.');
            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm('Proceed with clearing the listed tables and uploaded files? This action cannot be undone.')) {
            $this->warn('Operation cancelled.');
            return self::SUCCESS;
        }

        $this->setForeignKeyChecks(false);

        try {
            foreach ($targetTables as $table) {
                if (!Schema::hasTable($table)) {
                    continue;
                }
                DB::table($table)->delete();
                $this->resetAutoIncrement($table);
            }
        } finally {
            $this->setForeignKeyChecks(true);
        }

        $storageDirs = $transactionsOnly
            ? $this->transactionStorageDirs
            : array_merge($this->transactionStorageDirs, $this->fleetStorageDirs);

        $disk = Storage::disk('public');
        foreach ($storageDirs as $dir) {
            if ($disk->exists($dir)) {
                $disk->deleteDirectory($dir);
            }
        }

        $this->info('Application data and related public uploads have been cleared cleanly.');
        return self::SUCCESS;
    }

    /**
     * Toggle foreign key checks for MySQL/SQLite/PostgreSQL safely.
     */
    private function setForeignKeyChecks(bool $enabled): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS=' . ($enabled ? '1' : '0'));
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ' . ($enabled ? 'ON' : 'OFF'));
        }
    }

    /**
     * Reset auto-increment counters cleanly after deleting rows.
     */
    private function resetAutoIncrement(string $table): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
        } elseif ($driver === 'sqlite' && Schema::hasTable('sqlite_sequence')) {
            DB::table('sqlite_sequence')->where('name', $table)->delete();
        }
    }
}

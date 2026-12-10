<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ExpiryTracker
{
    public const FIELDS = [
        'stnk_expiry_date',
        'kir_expiry_date',
        'gps_expiry_date',
    ];

    /** @var array<string, bool> */
    private static array $expenseColumnCache = [];

    private static bool $columnsEnsured = false;

    /** @var array<int, array<string, mixed>> */
    private static array $capturedSnapshotByVehicle = [];

    /**
     * Ensure GPS and prev_* expiry columns exist on expenses for deployments before migrate runs.
     * Must NOT execute DDL inside an open DB transaction (MySQL implicit commit).
     */
    public static function ensureColumnsExist(): void
    {
        if (self::$columnsEnsured || DB::transactionLevel() > 0) {
            return;
        }

        self::$columnsEnsured = true;

        try {
            if (!Schema::hasTable('expenses')) {
                return;
            }

            $needGps       = !Schema::hasColumn('expenses', 'gps_expiry_date');
            $needPrevStnk  = !Schema::hasColumn('expenses', 'prev_stnk_expiry_date');
            $needPrevKir   = !Schema::hasColumn('expenses', 'prev_kir_expiry_date');
            $needPrevGps   = !Schema::hasColumn('expenses', 'prev_gps_expiry_date');
            $needExpItems  = !Schema::hasColumn('expenses', 'expense_items');

            if ($needGps || $needPrevStnk || $needPrevKir || $needPrevGps || $needExpItems) {
                Schema::table('expenses', function (Blueprint $table) use ($needGps, $needPrevStnk, $needPrevKir, $needPrevGps, $needExpItems) {
                    if ($needExpItems) {
                        $afterItems = Schema::hasColumn('expenses', 'expense_type') ? 'expense_type' : 'category';
                        $table->json('expense_items')->nullable()->after($afterItems);
                    }
                    if ($needGps) {
                        $afterCol = Schema::hasColumn('expenses', 'kir_expiry_date') ? 'kir_expiry_date' : 'notes';
                        $table->date('gps_expiry_date')->nullable()->after($afterCol);
                    }
                    if ($needPrevStnk) {
                        $table->date('prev_stnk_expiry_date')->nullable();
                    }
                    if ($needPrevKir) {
                        $table->date('prev_kir_expiry_date')->nullable();
                    }
                    if ($needPrevGps) {
                        $table->date('prev_gps_expiry_date')->nullable();
                    }
                });
                self::$expenseColumnCache = [];
            }
        } catch (\Throwable $e) {
            // Non-fatal fallback: HistoryRecord.extra_data still carries prev_* snapshots
            Log::warning('Failed to ensure expenses expiry columns exist: ' . $e->getMessage());
        }
    }

    /**
     * Consume the in-memory captured expiry/prev snapshot created during the same request.
     *
     * @return array<string, mixed>
     */
    public static function consumeCapturedSnapshot(?int $vehicleId): array
    {
        if (!$vehicleId || !isset(self::$capturedSnapshotByVehicle[$vehicleId])) {
            return [];
        }

        $snapshot = self::$capturedSnapshotByVehicle[$vehicleId];
        unset(self::$capturedSnapshotByVehicle[$vehicleId]);

        return $snapshot;
    }

    /**
     * Discard any unconsumed captured snapshot (e.g. if creation transaction failed).
     */
    public static function clearCapturedSnapshot(?int $vehicleId): void
    {
        if ($vehicleId) {
            unset(self::$capturedSnapshotByVehicle[$vehicleId]);
        }
    }

    /**
     * Check whether the expenses table currently has the given column (handles unmigrated DBs gracefully).
     */
    public static function expenseHasColumn(string $column): bool
    {
        if (!array_key_exists($column, self::$expenseColumnCache)) {
            self::$expenseColumnCache[$column] = Schema::hasColumn('expenses', $column);
        }

        return self::$expenseColumnCache[$column];
    }

    /**
     * Remove optional expiry/tracking keys from Expense persistence arrays when columns are not yet migrated.
     */
    public static function stripUnsupportedExpenseColumns(array &$attributes): void
    {
        if (array_key_exists('expense_items', $attributes) && !self::expenseHasColumn('expense_items')) {
            unset($attributes['expense_items']);
        }

        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $attributes) && !self::expenseHasColumn($field)) {
                unset($attributes[$field]);
            }

            $prevField = 'prev_' . $field;
            if (array_key_exists($prevField, $attributes) && !self::expenseHasColumn($prevField)) {
                unset($attributes[$prevField]);
            }
        }
    }

    /**
     * Capture previous vehicle expiry dates (and itemized expense breakdown fallback) before Expense creation.
     *
     * @return array<string, mixed>
     */
    public static function captureAndApplyOnCreate(Vehicle $vehicle, array &$validated): array
    {
        self::ensureColumnsExist();

        $vehicleUpdates = [];
        $snapshot = [];

        if (!empty($validated['expense_items']) && is_array($validated['expense_items'])) {
            $snapshot['expense_items'] = $validated['expense_items'];
        }

        foreach (self::FIELDS as $field) {
            if (!empty($validated[$field])) {
                $newDate = Carbon::parse($validated[$field])->toDateString();
                $prev    = $vehicle->{$field} ? Carbon::parse($vehicle->{$field})->toDateString() : null;
                $prevField = 'prev_' . $field;

                $snapshot[$field] = $newDate;
                $snapshot[$prevField] = $prev;
                $snapshot['prev_tracked_' . $field] = true;

                if (self::expenseHasColumn($prevField)) {
                    $validated[$prevField] = $prev;
                }
                $vehicleUpdates[$field] = $newDate;
            }
        }

        if (!empty($snapshot)) {
            self::$capturedSnapshotByVehicle[(int) $vehicle->id] = $snapshot;
        }

        self::stripUnsupportedExpenseColumns($validated);

        if (!empty($vehicleUpdates)) {
            $vehicle->update($vehicleUpdates);
        }

        return $snapshot;
    }

    /**
     * Sync vehicle expiry dates after updating an Expense (or its HistoryRecord).
     */
    public static function syncAfterExpenseUpdate(Vehicle $vehicle, Expense $expense, array $oldDates, array &$extraData = []): void
    {
        self::ensureColumnsExist();

        $vehicleUpdates = [];
        $expPrevUpdates = [];

        foreach (self::FIELDS as $field) {
            $newVal = $expense->{$field}
                ? Carbon::parse($expense->{$field})->toDateString()
                : (!empty($extraData[$field]) ? Carbon::parse($extraData[$field])->toDateString() : null);
            $oldVal = !empty($oldDates[$field]) ? Carbon::parse($oldDates[$field])->toDateString() : null;

            if ($newVal === $oldVal) {
                continue;
            }

            $prevField = 'prev_' . $field;
            if ($oldVal === null && $newVal !== null && empty($extraData['prev_tracked_' . $field]) && $expense->{$prevField} === null) {
                $currentPrev = $vehicle->{$field} ? Carbon::parse($vehicle->{$field})->toDateString() : null;
                $extraData[$prevField] = $currentPrev;
                $extraData['prev_tracked_' . $field] = true;
                if (self::expenseHasColumn($prevField)) {
                    $expPrevUpdates[$prevField] = $currentPrev;
                }
            }

            if (!self::expenseHasColumn($field)) {
                if ($newVal !== null) {
                    $vehicleUpdates[$field] = $newVal;
                } elseif (array_key_exists($prevField, $extraData)) {
                    $vehicleUpdates[$field] = $extraData[$prevField] ? Carbon::parse($extraData[$prevField])->toDateString() : null;
                }
                continue;
            }

            $latestRemaining = Expense::where('vehicle_id', $vehicle->id)
                ->whereNotNull($field)
                ->orderBy('expense_date', 'desc')
                ->orderBy('id', 'desc')
                ->first();

            if ($latestRemaining && (int) $latestRemaining->id === (int) $expense->id) {
                $vehicleUpdates[$field] = $newVal;
            } elseif ($latestRemaining) {
                $vehicleUpdates[$field] = Carbon::parse($latestRemaining->{$field})->toDateString();
            } else {
                // Expiry date was cleared on the only renewal record -> revert to prev
                $prevRaw = $expense->{$prevField} ?? ($extraData[$prevField] ?? null);
                $vehicleUpdates[$field] = $prevRaw
                    ? Carbon::parse($prevRaw)->toDateString()
                    : null;
            }
        }

        if (!empty($expPrevUpdates)) {
            Expense::withoutEvents(fn () => $expense->update($expPrevUpdates));
        }

        if (!empty($vehicleUpdates)) {
            $vehicle->update($vehicleUpdates);
        }
    }

    /**
     * Revert vehicle expiry dates when a Perpanjangan expense/history record is deleted.
     */
    public static function revertOnExpenseDelete(?Vehicle $vehicle, ?Expense $expense, array $extraData = []): void
    {
        if (!$vehicle) {
            return;
        }

        $vehicleUpdates = [];

        foreach (self::FIELDS as $field) {
            $deletedRaw = $expense?->{$field} ?? ($extraData[$field] ?? null);
            if (empty($deletedRaw)) {
                continue;
            }

            $deletedStr = Carbon::parse($deletedRaw)->toDateString();
            $currentStr = $vehicle->{$field} ? Carbon::parse($vehicle->{$field})->toDateString() : null;

            // Only revert if the vehicle currently holds the date from this deleted transaction (or is unset)
            if ($currentStr !== null && $currentStr !== $deletedStr) {
                continue;
            }

            $latestRemainingDate = null;
            if (self::expenseHasColumn($field)) {
                $latestRemainingQuery = Expense::where('vehicle_id', $vehicle->id)
                    ->whereNotNull($field)
                    ->orderBy('expense_date', 'desc')
                    ->orderBy('id', 'desc');
                if ($expense) {
                    $latestRemainingQuery->where('id', '!=', $expense->id);
                }
                $latestRemaining = $latestRemainingQuery->first();
                if ($latestRemaining && !empty($latestRemaining->{$field})) {
                    $latestRemainingDate = Carbon::parse($latestRemaining->{$field})->toDateString();
                }
            } else {
                // Fallback for read-only schemas where new expiry columns could not be added
                $histQuery = \App\Models\HistoryRecord::where('vehicle_id', $vehicle->id)
                    ->where('related_type', 'like', '%Expense')
                    ->orderBy('date', 'desc')
                    ->orderBy('id', 'desc');
                if ($expense) {
                    $histQuery->where('related_id', '!=', $expense->id);
                }
                foreach ($histQuery->get(['id', 'extra_data']) as $histRow) {
                    $hExtra = is_array($histRow->extra_data) ? $histRow->extra_data : (json_decode((string) $histRow->extra_data, true) ?: []);
                    if (!empty($hExtra[$field])) {
                        $latestRemainingDate = Carbon::parse($hExtra[$field])->toDateString();
                        break;
                    }
                }
            }

            if ($latestRemainingDate !== null) {
                $vehicleUpdates[$field] = $latestRemainingDate;
            } else {
                $prevRaw = $expense?->{'prev_' . $field} ?? ($extraData['prev_' . $field] ?? null);
                $vehicleUpdates[$field] = $prevRaw ? Carbon::parse($prevRaw)->toDateString() : null;
            }
        }

        if (!empty($vehicleUpdates)) {
            $vehicle->update($vehicleUpdates);
        }
    }
}

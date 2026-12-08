<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\Vehicle;
use Carbon\Carbon;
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
     * Capture previous vehicle expiry dates before applying new renewal dates on Expense creation.
     */
    public static function captureAndApplyOnCreate(Vehicle $vehicle, array &$validated): void
    {
        $vehicleUpdates = [];

        foreach (self::FIELDS as $field) {
            if (!empty($validated[$field])) {
                $prev = $vehicle->{$field} ? Carbon::parse($vehicle->{$field})->toDateString() : null;
                $prevField = 'prev_' . $field;
                if (self::expenseHasColumn($prevField)) {
                    $validated[$prevField] = $prev;
                }
                $vehicleUpdates[$field] = Carbon::parse($validated[$field])->toDateString();
            }
        }

        self::stripUnsupportedExpenseColumns($validated);

        if (!empty($vehicleUpdates)) {
            $vehicle->update($vehicleUpdates);
        }
    }

    /**
     * Sync vehicle expiry dates after updating an Expense (or its HistoryRecord).
     */
    public static function syncAfterExpenseUpdate(Vehicle $vehicle, Expense $expense, array $oldDates): void
    {
        $vehicleUpdates = [];

        foreach (self::FIELDS as $field) {
            if (!self::expenseHasColumn($field)) {
                continue;
            }

            $newVal = $expense->{$field} ? Carbon::parse($expense->{$field})->toDateString() : null;
            $oldVal = !empty($oldDates[$field]) ? Carbon::parse($oldDates[$field])->toDateString() : null;

            if ($newVal === $oldVal) {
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
                $vehicleUpdates[$field] = $expense->{'prev_' . $field}
                    ? Carbon::parse($expense->{'prev_' . $field})->toDateString()
                    : null;
            }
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

            $latestRemaining = null;
            if (self::expenseHasColumn($field)) {
                $latestRemainingQuery = Expense::where('vehicle_id', $vehicle->id)
                    ->whereNotNull($field)
                    ->orderBy('expense_date', 'desc')
                    ->orderBy('id', 'desc');
                if ($expense) {
                    $latestRemainingQuery->where('id', '!=', $expense->id);
                }
                $latestRemaining = $latestRemainingQuery->first();
            }

            if ($latestRemaining) {
                $vehicleUpdates[$field] = Carbon::parse($latestRemaining->{$field})->toDateString();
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

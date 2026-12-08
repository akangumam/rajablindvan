<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\FuelFill;
use App\Models\Income;
use App\Models\Maintenance;
use Carbon\Carbon;

class OdometerValidator
{
    /**
     * Compute chronological min/max odometer bounds for a vehicle at a given date & optional time.
     *
     * Rules:
     * - Earlier transactions (date < target, or same date & earlier time) establish the minimum allowed KM.
     * - Later transactions (date > target, or same date & later time) establish the maximum allowed KM.
     *
     * @param  array{type?: string, id?: int}|null  $exclude  Source record to exclude when updating.
     * @return array{min: ?float, min_date: ?string, max: ?float, max_date: ?string}
     */
    public static function bounds(int $vehicleId, string $date, ?string $time = null, ?array $exclude = null): array
    {
        $targetDate = Carbon::parse($date)->toDateString();
        $targetTime = self::normalizeTime($time);

        $excludeType = $exclude['type'] ?? null;
        $excludeId   = isset($exclude['id']) ? (int) $exclude['id'] : null;

        $entries = [];

        // 1. Maintenances
        $maintQuery = Maintenance::where('vehicle_id', $vehicleId)
            ->whereNotNull('odometer')
            ->where('odometer', '>', 0);
        if ($excludeType === 'Maintenance' && $excludeId) {
            $maintQuery->where('id', '!=', $excludeId);
        }
        foreach ($maintQuery->get(['id', 'service_date', 'maintenance_date', 'service_time', 'odometer']) as $m) {
            $d = $m->service_date ?? $m->maintenance_date;
            if (!$d) {
                continue;
            }
            $entries[] = [
                'date'     => Carbon::parse($d)->toDateString(),
                'time'     => self::normalizeTime($m->service_time),
                'odometer' => (float) $m->odometer,
            ];
        }

        // 2. Expenses
        $expQuery = Expense::where('vehicle_id', $vehicleId)
            ->whereNotNull('odometer')
            ->where('odometer', '>', 0);
        if ($excludeType === 'Expense' && $excludeId) {
            $expQuery->where('id', '!=', $excludeId);
        }
        foreach ($expQuery->get(['id', 'expense_date', 'expense_time', 'odometer']) as $e) {
            if (!$e->expense_date) {
                continue;
            }
            $entries[] = [
                'date'     => Carbon::parse($e->expense_date)->toDateString(),
                'time'     => self::normalizeTime($e->expense_time),
                'odometer' => (float) $e->odometer,
            ];
        }

        // 3. Incomes
        $incQuery = Income::where('vehicle_id', $vehicleId)
            ->whereNotNull('odometer')
            ->where('odometer', '>', 0);
        if ($excludeType === 'Income' && $excludeId) {
            $incQuery->where('id', '!=', $excludeId);
        }
        foreach ($incQuery->get(['id', 'income_date', 'income_time', 'odometer']) as $inc) {
            if (!$inc->income_date) {
                continue;
            }
            $entries[] = [
                'date'     => Carbon::parse($inc->income_date)->toDateString(),
                'time'     => self::normalizeTime($inc->income_time),
                'odometer' => (float) $inc->odometer,
            ];
        }

        // 4. Fuel Fills
        $fuelQuery = FuelFill::where('vehicle_id', $vehicleId)
            ->whereNotNull('odometer')
            ->where('odometer', '>', 0);
        if ($excludeType === 'FuelFill' && $excludeId) {
            $fuelQuery->where('id', '!=', $excludeId);
        }
        foreach ($fuelQuery->get(['id', 'fill_date', 'time', 'odometer']) as $f) {
            if (!$f->fill_date) {
                continue;
            }
            $entries[] = [
                'date'     => Carbon::parse($f->fill_date)->toDateString(),
                'time'     => self::normalizeTime($f->time),
                'odometer' => (float) $f->odometer,
            ];
        }

        $minOdo  = null;
        $minDate = null;
        $maxOdo  = null;
        $maxDate = null;

        foreach ($entries as $entry) {
            $recDate = $entry['date'];
            $recTime = $entry['time'];
            $recOdo  = $entry['odometer'];

            $isEarlier = ($recDate < $targetDate)
                || ($recDate === $targetDate && $recTime !== null && $targetTime !== null && $recTime < $targetTime);

            $isLater = ($recDate > $targetDate)
                || ($recDate === $targetDate && $recTime !== null && $targetTime !== null && $recTime > $targetTime);

            if ($isEarlier && ($minOdo === null || $recOdo > $minOdo)) {
                $minOdo  = $recOdo;
                $minDate = Carbon::parse($recDate)->format('d M Y');
            }

            if ($isLater && ($maxOdo === null || $recOdo < $maxOdo)) {
                $maxOdo  = $recOdo;
                $maxDate = Carbon::parse($recDate)->format('d M Y');
            }
        }

        return [
            'min'      => $minOdo,
            'min_date' => $minDate,
            'max'      => $maxOdo,
            'max_date' => $maxDate,
        ];
    }

    /**
     * Validate an odometer reading against chronological bounds for the given vehicle & date/time.
     * Returns an Indonesian error message if invalid, or null if valid.
     *
     * @param  array{type?: string, id?: int}|null  $exclude
     */
    public static function validate(int $vehicleId, float $odometer, string $date, ?string $time = null, ?array $exclude = null): ?string
    {
        $bounds = self::bounds($vehicleId, $date, $time, $exclude);

        if ($bounds['min'] !== null && $odometer < $bounds['min']) {
            $fmt = number_format($bounds['min'], 0, ',', '.');
            return "Odometer tidak boleh lebih kecil dari catatan sebelumnya ({$fmt} KM pada {$bounds['min_date']}).";
        }

        if ($bounds['max'] !== null && $odometer > $bounds['max']) {
            $fmt = number_format($bounds['max'], 0, ',', '.');
            return "Odometer tidak boleh lebih besar dari catatan setelahnya ({$fmt} KM pada {$bounds['max_date']}).";
        }

        return null;
    }

    private static function normalizeTime($time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }
        $str = trim((string) $time);
        if (preg_match('/^(\d{1,2}):(\d{2})/', $str, $m)) {
            return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        }
        return null;
    }
}

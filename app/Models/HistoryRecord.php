<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoryRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'type',
        'title',
        'description',
        'location',
        'cost',
        'odometer',
        'date',
        'extra_data',
        'related_id',
        'related_type',
    ];

    protected $casts = [
        'date' => 'date',
        'cost' => 'decimal:2',
        'extra_data' => 'array',
    ];

    /**
     * Kolom history_records.odometer bertipe integer, sedangkan sumbernya (expense, dll.)
     * berupa decimal. Bulatkan ke KM utuh; kosong/0 disimpan sebagai null.
     */
    public static function normalizeOdometer($value): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        $km = (int) round((float) $value);
        return $km > 0 ? $km : null;
    }

    /**
     * Relationship to vehicle
     */
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the related model (polymorphic)
     */
    public function related()
    {
        return $this->morphTo();
    }

    /**
     * Scope for filtering by vehicle
     */
    public function scopeForVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    /**
     * Scope for filtering by type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Create history record from FuelFill
     */
    public static function createFromFuelFill($fuelFill)
    {
        // Try to match location with registered locations
        $locationText = $fuelFill->location ?? $fuelFill->gas_station ?? $fuelFill->spbu ?? $fuelFill->station_name;
        $matchedLocation = static::findMatchingLocation($locationText);

        return static::create([
            'vehicle_id' => $fuelFill->vehicle_id,
            'type' => 'refueling',
            'title' => 'Pengisian BBM',
            'description' => $fuelFill->notes,
            'location' => $matchedLocation ?: $locationText,
            'cost' => $fuelFill->total_cost ?? $fuelFill->cost,
            'odometer' => $fuelFill->odometer,
            'date' => $fuelFill->fill_date,
            'extra_data' => [
                'fuel_type' => $fuelFill->fuel_type,
                'liters' => $fuelFill->liters,
                'price_per_liter' => $fuelFill->price_per_liter,
                'time' => $fuelFill->time,
                'driver' => $fuelFill->driver,
                'payment_method' => static::findMatchingPaymentMethod($fuelFill->payment_method) ?: $fuelFill->payment_method,
            ],
            'related_id' => $fuelFill->id,
            'related_type' => 'App\Models\FuelFill',
        ]);
    }

    /**
     * Parse itemized service breakdown from a Maintenance model.
     */
    public static function parseServiceItemsFromMaintenance($maintenance): array
    {
        $items = [];
        $description = (string) ($maintenance->description ?? '');

        if (preg_match('/Service Breakdown:\s*\R([\s\S]*?)(?:\R\R|$)/i', $description, $matches)) {
            $lines = preg_split('/\R/', trim($matches[1]));
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') continue;

                if (preg_match('/^(.+?)\s*\(Rp\s*([0-9.,]+)\)$/i', $line, $m)) {
                    $price = (float) str_replace(['.', ','], ['', ''], $m[2]);
                    $items[] = [
                        'name' => trim($m[1]),
                        'price' => $price,
                    ];
                } else {
                    $items[] = [
                        'name' => $line,
                        'price' => null,
                    ];
                }
            }
        }

        if (empty($items)) {
            $serviceTypeText = (string) ($maintenance->service_type ?? $maintenance->type ?? '');
            if ($serviceTypeText !== '') {
                $parts = array_filter(array_map('trim', explode(',', $serviceTypeText)));
                $totalCost = (float) ($maintenance->total_cost ?? $maintenance->cost ?? 0);
                foreach ($parts as $part) {
                    $items[] = [
                        'name' => $part,
                        'price' => count($parts) === 1 ? $totalCost : null,
                    ];
                }
            }
        }

        return $items;
    }

    /**
     * Create history record from Maintenance
     */
    public static function createFromMaintenance($maintenance)
    {
        $type = 'service';
        $title = 'Servis';

        // Detect oil change
        if (str_contains(strtolower($maintenance->service_type ?? ''), 'oli') ||
            str_contains(strtolower($maintenance->type ?? ''), 'oil')) {
            $type = 'oil_change';
            $title = 'Ganti Oli';
        }

        $date = $maintenance->service_date ?? $maintenance->maintenance_date;

        // Try to match location with registered locations
        $locationText = $maintenance->place ?? $maintenance->workshop ?? $maintenance->workshop_name ?? $maintenance->location;
        $matchedLocation = static::findMatchingLocation($locationText);

        // Try to match service type with registered service types
        $serviceTypeText = $maintenance->service_type ?? $maintenance->type;
        $matchedServiceType = static::findMatchingServiceType($serviceTypeText);
        $serviceItems = static::parseServiceItemsFromMaintenance($maintenance);

        return static::create([
            'vehicle_id' => $maintenance->vehicle_id,
            'type' => $type,
            'title' => $title,
            'description' => $maintenance->notes,
            'location' => $matchedLocation ?: $locationText,
            'cost' => $maintenance->total_cost ?? $maintenance->cost,
            'odometer' => $maintenance->odometer,
            'date' => $date,
            'extra_data' => [
                'service_type' => $matchedServiceType ?: $serviceTypeText,
                'service_items' => $serviceItems,
                'workshop' => $matchedLocation ?: ($maintenance->place ?? $maintenance->workshop ?? $maintenance->workshop_name),
                'time' => $maintenance->service_time,
                'user_id' => $maintenance->user_id,
                'payment_method' => static::findMatchingPaymentMethod($maintenance->payment_method) ?: $maintenance->payment_method,
                'checklist' => 'checklist',
            ],
            'related_id' => $maintenance->id,
            'related_type' => 'App\Models\Maintenance',
        ]);
    }

    /**
     * Parse itemized expense breakdown from an Expense model.
     */
    public static function parseExpenseItemsFromExpense($expense): array
    {
        if (method_exists($expense, 'getNormalizedItems')) {
            return $expense->getNormalizedItems();
        }

        return [];
    }

    /**
     * Create history record from Expense
     */
    public static function createFromExpense($expense)
    {
        $expenseItems = static::parseExpenseItemsFromExpense($expense);

        // Map expense categories to history types
        $typeMapping = [
            'registration' => 'registration',
            'stnk'         => 'registration',
            'kir'          => 'registration',
            'parkir'       => 'parking',
            'parking'      => 'parking',
            'park'         => 'parking',
            'tol'          => 'toll',
            'toll'         => 'toll',
            'cuci'         => 'wash',
            'wash'         => 'wash',
            'steam'        => 'wash',
            'salon'        => 'wash',
            'poles'        => 'wash',
            'wax'          => 'wash',
        ];

        $type = 'other';
        // Check category first
        $category = strtolower($expense->category ?? '');
        // Also check description as fallback
        $description = strtolower($expense->description ?? '');
        $textToCheck = $category . ' ' . $description;

        if (count($expenseItems) > 1) {
            if (str_contains($textToCheck, 'stnk') || str_contains($textToCheck, 'kir') || str_contains($textToCheck, 'registration')) {
                $type = 'registration';
            }
        } else {
            foreach ($typeMapping as $key => $value) {
                if (str_contains($textToCheck, $key)) {
                    $type = $value;
                    break;
                }
            }
        }

        // Try to match expense category with registered expense types
        $matchedExpenseType = static::findMatchingExpenseType($expense->category);

        // Try to match payment method with registered payment methods
        $matchedPaymentMethod = static::findMatchingPaymentMethod($expense->payment_method);

        // Get location name - handle if location is an object or string
        $locationName = null;
        if ($expense->location !== null) {
            if (is_object($expense->location)) {
                $locationName = $expense->location->name ?? null;
            } else {
                $locationName = $expense->location;
            }
        }
        // Fallback to place field if location is empty
        if (empty($locationName) && !empty($expense->place)) {
            $locationName = $expense->place;
        }

        // Merge any in-memory expiry/prev snapshot captured on Expense creation (fallback if prev_* columns weren't migrated yet)
        $expirySnapshot = \App\Support\ExpiryTracker::consumeCapturedSnapshot($expense->vehicle_id ? (int) $expense->vehicle_id : null);

        $formatDate = static function ($value): ?string {
            return $value ? \Carbon\Carbon::parse($value)->toDateString() : null;
        };

        $resolvedItems = !empty($expenseItems) ? $expenseItems : ($expirySnapshot['expense_items'] ?? null);

        $extraData = array_filter([
            'category'              => $matchedExpenseType ?: $expense->category,
            'expense_items'         => !empty($resolvedItems) ? $resolvedItems : null,
            'payment_method'        => $matchedPaymentMethod ?: $expense->payment_method,
            'time'                  => $expense->expense_time,
            'user_id'               => $expense->user_id,
            'stnk_expiry_date'      => $formatDate($expense->stnk_expiry_date) ?? ($expirySnapshot['stnk_expiry_date'] ?? null),
            'kir_expiry_date'       => $formatDate($expense->kir_expiry_date) ?? ($expirySnapshot['kir_expiry_date'] ?? null),
            'gps_expiry_date'       => $formatDate($expense->gps_expiry_date) ?? ($expirySnapshot['gps_expiry_date'] ?? null),
            'prev_stnk_expiry_date' => $formatDate($expense->prev_stnk_expiry_date) ?? ($expirySnapshot['prev_stnk_expiry_date'] ?? null),
            'prev_kir_expiry_date'  => $formatDate($expense->prev_kir_expiry_date) ?? ($expirySnapshot['prev_kir_expiry_date'] ?? null),
            'prev_gps_expiry_date'  => $formatDate($expense->prev_gps_expiry_date) ?? ($expirySnapshot['prev_gps_expiry_date'] ?? null),
            'prev_tracked_stnk_expiry_date' => ($expense->prev_stnk_expiry_date !== null || !empty($expirySnapshot['prev_tracked_stnk_expiry_date'])) ? true : null,
            'prev_tracked_kir_expiry_date'  => ($expense->prev_kir_expiry_date !== null || !empty($expirySnapshot['prev_tracked_kir_expiry_date'])) ? true : null,
            'prev_tracked_gps_expiry_date'  => ($expense->prev_gps_expiry_date !== null || !empty($expirySnapshot['prev_tracked_gps_expiry_date'])) ? true : null,
        ], fn ($v) => $v !== null);

        $primaryTitle = method_exists($expense, 'getPrimaryTitle')
            ? $expense->getPrimaryTitle()
            : ($expense->category ?: ($expense->description ?: 'Pengeluaran'));

        return static::create([
            'vehicle_id' => $expense->vehicle_id,
            'type' => $type,
            'title' => $primaryTitle,
            'description' => $expense->notes,
            'location' => $locationName,
            'cost' => $expense->amount ?? $expense->cost,
            'odometer' => static::normalizeOdometer($expense->odometer),
            'date' => $expense->expense_date,
            'extra_data' => $extraData,
            'related_id' => $expense->id,
            'related_type' => 'App\Models\Expense',
        ]);
    }

    /**
     * Create history record from Income
     */
    public static function createFromIncome($income)
    {
        return static::create([
            'vehicle_id'   => $income->vehicle_id,
            'type'         => 'income',
            'title'        => $income->type ?? 'Pendapatan',
            'description'  => $income->notes ?? $income->description,
            'location'     => null,
            'cost'         => $income->amount,
            'odometer'     => $income->odometer ?? null,
            'date'         => $income->income_date,
            'extra_data'   => array_filter([
                'income_type'    => $income->type,
                'payment_method' => $income->payment_method ?: null,
                'time'           => $income->income_time,
                'user_id'        => $income->user_id,
                'customer_id'    => $income->customer_id,
                'customer_name'  => $income->customer_id ? Customer::where('id', $income->customer_id)->value('name') : null,
            ], fn ($v) => $v !== null),
            'related_id'   => $income->id,
            'related_type' => 'App\Models\Income',
        ]);
    }

    /**
     * Find matching registered place name by text
     */
    private static function findMatchingLocation($locationText)
    {
        if (empty($locationText)) {
            return null;
        }

        try {
            \App\Models\Place::ensureTableExists();

            // Try exact match first
            $place = \App\Models\Place::where('is_active', true)
                ->where('name', $locationText)
                ->first();

            if ($place) {
                return $place->name;
            }

            // Try partial match (case insensitive)
            $place = \App\Models\Place::where('is_active', true)
                ->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($locationText) . '%'])
                ->first();

            if ($place) {
                return $place->name;
            }
        } catch (\Throwable $e) {
            try {
                $location = \App\Models\Location::where('is_active', true)
                    ->where('name', $locationText)
                    ->first();
                if ($location) return $location->name;
            } catch (\Throwable $e2) {}
        }

        // No match found, return original text
        return null;
    }

    /**
     * Find matching service type by name
     */
    private static function findMatchingServiceType($serviceTypeText)
    {
        if (empty($serviceTypeText)) {
            return null;
        }

        // Try exact match
        $serviceType = \App\Models\ServiceType::where('is_active', true)
            ->where('name', $serviceTypeText)
            ->first();

        if ($serviceType) {
            return $serviceType->name;
        }

        // Try partial match (case insensitive)
        $serviceType = \App\Models\ServiceType::where('is_active', true)
            ->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($serviceTypeText) . '%'])
            ->first();

        if ($serviceType) {
            return $serviceType->name;
        }

        return null;
    }

    /**
     * Find matching expense type by category
     */
    private static function findMatchingExpenseType($categoryText)
    {
        if (empty($categoryText)) {
            return null;
        }

        // Try exact match
        $expenseType = \App\Models\ExpenseType::where('is_active', true)
            ->where('name', $categoryText)
            ->first();

        if ($expenseType) {
            return $expenseType->name;
        }

        // Try partial match (case insensitive)
        $expenseType = \App\Models\ExpenseType::where('is_active', true)
            ->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($categoryText) . '%'])
            ->first();

        if ($expenseType) {
            return $expenseType->name;
        }

        return null;
    }

    /**
     * Find matching payment method by name
     */
    private static function findMatchingPaymentMethod($paymentMethodText)
    {
        if (empty($paymentMethodText)) {
            return null;
        }

        // Try exact match
        $paymentMethod = \App\Models\PaymentMethod::where('is_active', true)
            ->where('name', $paymentMethodText)
            ->first();

        if ($paymentMethod) {
            return $paymentMethod->name;
        }

        // Try partial match (case insensitive)
        $paymentMethod = \App\Models\PaymentMethod::where('is_active', true)
            ->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($paymentMethodText) . '%'])
            ->first();

        if ($paymentMethod) {
            return $paymentMethod->name;
        }

        return null;
    }
}

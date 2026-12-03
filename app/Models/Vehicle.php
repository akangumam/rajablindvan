<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Vehicle extends Model
{
    protected static bool $photoColumnChecked = false;

    protected $fillable = [
        'name',
        'brand',
        'model',
        'year',
        'license_plate',
        'vehicle_type',
        'chassis_number',
        'engine_number',
        'stnk_number',
        'stnk_expiry_date',
        'kir_number',
        'kir_expiry_date',
        'gps_expiry_date',
        'barcode_path',
        'photo_path',
        'document_name',
        'document_path',
        'engine_type',
        'transmission',
        'tank_capacity',
        'odometer',
        'color',
        'notes',
        'location_id',
        'is_active',
        'daily_rental_rate',
        'weekly_rental_rate',
        'monthly_rental_rate',
        'investor_id',
        'ownership_type'
    ];

    protected $casts = [
        'tank_capacity' => 'decimal:2',
        'odometer' => 'decimal:2',
        'is_active' => 'boolean',
        'daily_rental_rate' => 'decimal:2',
        'weekly_rental_rate' => 'decimal:2',
        'monthly_rental_rate' => 'decimal:2',
        'stnk_expiry_date' => 'date',
        'kir_expiry_date' => 'date',
        'gps_expiry_date' => 'date'
    ];

    // Relationships
    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function investor()
    {
        return $this->belongsTo(Investor::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_vehicles')
                    ->withTimestamps();
    }

    public function assignedDrivers()
    {
        return $this->users()->where('user_type', 'Sopir');
    }

    public function fuelFills(): HasMany
    {
        return $this->hasMany(FuelFill::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class);
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VehicleDocument::class);
    }

    // Accessor & Mutator
    public function getFullNameAttribute(): string
    {
        return "{$this->brand} {$this->model} ({$this->year})";
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Helper methods
    public function getLatestOdometer(): float
    {
        $latestFuel = $this->fuelFills()->latest('fill_date')->first();
        $latestMaintenance = $this->maintenances()->latest('maintenance_date')->first();
        $latestIncome = $this->incomes()->latest('income_date')->first();

        $fuelOdo = $latestFuel ? $latestFuel->odometer : 0;
        $maintenanceOdo = $latestMaintenance ? $latestMaintenance->odometer : 0;
        $incomeOdo = $latestIncome ? $latestIncome->odometer : 0;

        return (float) max($this->odometer ?? 0, $fuelOdo, $maintenanceOdo, $incomeOdo);
    }

    public function getTotalExpenses(): float
    {
        return $this->expenses()->sum('amount');
    }

    public function getAverageFuelEfficiency(): float
    {
        return $this->fuelFills()->where('fuel_efficiency', '>', 0)->avg('fuel_efficiency') ?? 0;
    }

    /**
     * Get minimum valid odometer for next entry
     * For rental business - odometer must always increase
     */
    public function getMinimumOdometer(): float
    {
        return $this->getLatestOdometer();
    }

    /**
     * Validate if new odometer reading is valid
     */
    public function isValidOdometer(float $newOdometer): bool
    {
        return $newOdometer >= $this->getMinimumOdometer();
    }

    /**
     * Get odometer validation message
     */
    public function getOdometerValidationMessage(): string
    {
        $minOdo = $this->getMinimumOdometer();
        return "Odometer harus lebih besar atau sama dengan {$minOdo} km (odometer terakhir)";
    }

    /**
     * Check if vehicle is available for rental
     */
    public function isAvailableForRental($startDate = null, $endDate = null): bool
    {
        if (!$this->is_active) {
            return false;
        }

        // Check if there's any active rental
        $activeRental = $this->rentals()->whereIn('status', ['reserved', 'active'])->first();
        if ($activeRental) {
            return false;
        }

        // If dates provided, check for conflicts
        if ($startDate && $endDate) {
            $conflictingRentals = $this->rentals()
                ->whereIn('status', ['reserved', 'active'])
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('start_date', [$startDate, $endDate])
                          ->orWhereBetween('end_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->where('start_date', '<=', $startDate)
                                ->where('end_date', '>=', $endDate);
                          });
                })->exists();

            return !$conflictingRentals;
        }

        return true;
    }

    /**
     * Get current rental status
     */
    public function getCurrentRentalStatus(): ?string
    {
        $activeRental = $this->rentals()->whereIn('status', ['reserved', 'active', 'booked'])->latest()->first();
        if ($activeRental) {
            return $activeRental->status;
        }
        
        $activeOrder = $this->orders()->whereIn('status', ['active', 'Active', 'ACTIVE'])->latest()->first();
        if ($activeOrder) {
            return 'booked';
        }
        
        return null;
    }

    /**
     * Check if vehicle is currently booked (used by Web Dashboard)
     */
    public function isCurrentlyBooked(): bool
    {
        $hasActiveRental = $this->rentals()->whereIn('status', ['active', 'Active', 'ACTIVE', 'booked', 'Booked', 'BOOKED'])->exists();
        $hasActiveOrder = $this->orders()->whereIn('status', ['active', 'Active', 'ACTIVE'])->exists();
        
        return $hasActiveRental || $hasActiveOrder;
    }

    /**
     * Get current rental
     */
    public function getCurrentRental(): ?Rental
    {
        return $this->rentals()->whereIn('status', ['reserved', 'active'])->first();
    }

    /**
     * Get brand logo path
     */
    public function getBrandLogo(): string
    {
        $brandLower = strtolower($this->brand);
        $logoPath = "assets/logos/brands/{$brandLower}.svg";

        // Check if specific brand logo exists
        if (file_exists(public_path($logoPath))) {
            return $logoPath;
        }

        // Return default logo if brand specific doesn't exist
        return "assets/logos/brands/default.svg";
    }

    /**
     * Get brand logo URL
     */
    public function getBrandLogoUrl(): string
    {
        return asset($this->getBrandLogo());
    }

    /**
     * Ensure vehicles.photo_path column exists on deployments before migrate runs.
     */
    public static function ensurePhotoColumnExists(): void
    {
        if (static::$photoColumnChecked) {
            return;
        }
        static::$photoColumnChecked = true;

        try {
            if (Schema::hasTable('vehicles') && !Schema::hasColumn('vehicles', 'photo_path')) {
                Schema::table('vehicles', function (Blueprint $table) {
                    $table->string('photo_path')->nullable()->after('barcode_path');
                });
            }
        } catch (\Throwable $e) {
            // Non-fatal fallback
        }
    }

    /**
     * Get primary cover photo URL (uploaded cover photo, then first image document, or null).
     */
    public function getCoverPhotoUrlAttribute(): ?string
    {
        if (!empty($this->photo_path)) {
            return asset('storage/' . $this->photo_path);
        }

        if ($this->relationLoaded('documents')) {
            $imgDoc = $this->documents->firstWhere('file_type', 'image');
            if ($imgDoc && !empty($imgDoc->document_path)) {
                return asset('storage/' . $imgDoc->document_path);
            }
        }

        return null;
    }
}

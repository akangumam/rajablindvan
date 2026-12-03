<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Customer extends Model
{
    protected static bool $photoColumnChecked = false;

    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'company_name',
        'company_address',
        'pic_name',
        'contact_number',
        'photo_path',
        'phone',
        'email',
        'user_type',
        'id_number',
        'license_category',
        'license_expiry',
        'address',
        'birth_date',
        'gender',
        'emergency_contact',
        'emergency_phone',
        'notes',
        'is_active'
    ];

    protected $casts = [
        'birth_date' => 'date',
        'license_expiry' => 'date',
        'is_active' => 'boolean'
    ];

    // Relationships
    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Accessors
    public function getFullNameAttribute(): string
    {
        return $this->name;
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? $this->birth_date->age : null;
    }

    // Helper methods
    public function getActiveRentals()
    {
        return $this->rentals()->whereIn('status', ['reserved', 'active'])->get();
    }

    public function getTotalRentals(): int
    {
        return $this->rentals()->count();
    }

    public function getTotalSpent(): float
    {
        return $this->rentals()->sum('total_amount');
    }

    /**
     * Ensure customers.photo_path column exists on deployments before migrate runs.
     */
    public static function ensurePhotoColumnExists(): void
    {
        if (static::$photoColumnChecked) {
            return;
        }
        static::$photoColumnChecked = true;

        try {
            if (Schema::hasTable('customers') && !Schema::hasColumn('customers', 'photo_path')) {
                Schema::table('customers', function (Blueprint $table) {
                    $table->string('photo_path')->nullable()->after('contact_number');
                });
            }
        } catch (\Throwable $e) {
            // Non-fatal fallback
        }
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (!empty($this->photo_path)) {
            return asset('storage/' . $this->photo_path);
        }

        return null;
    }

    public function getInitialsAttribute(): string
    {
        $label = trim((string) ($this->company_name ?: $this->name ?: 'C'));
        $words = preg_split('/\s+/', $label) ?: [];
        if (count($words) >= 2) {
            return strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        }

        return strtoupper(mb_substr($label, 0, 2));
    }
}

<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'location_id',
        'investor_id',
        'name',
        'first_name',
        'last_name',
        'title',
        'email',
        'phone',
        'user_type', // Pengelola or Sopir
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function assignRole(string $role): void
    {
        if (!in_array($role, ['super_admin', 'admin', 'manager', 'operator', 'investor', 'staff'])) {
            throw new \InvalidArgumentException('Invalid role');
        }
        $this->role = $role;
        $this->save();
    }

    public function investor()
    {
        return $this->belongsTo(Investor::class);
    }

    // Relationships
    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function vehicles()
    {
        return $this->belongsToMany(Vehicle::class, 'user_vehicles')
                    ->withTimestamps();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByRole($query, $role)
    {
        return $query->where('role', $role);
    }

    public function scopeByLocation($query, $locationId)
    {
        return $query->where('location_id', $locationId);
    }

    public function scopePengelola($query)
    {
        return $query->where('user_type', 'Pengelola');
    }

    public function scopeSopir($query)
    {
        return $query->where('user_type', 'Sopir');
    }

    // Helper methods
    public function isSuperAdmin()
    {
        return $this->role === 'super_admin';
    }
    
    public function isAdmin()
    {
        return $this->role === 'admin' || $this->isSuperAdmin(); // Super Admin & Admin
    }

    public function isManager()
    {
        return $this->role === 'manager' || $this->isAdmin(); // Sales role
    }

    public function isOperator()
    {
        return $this->role === 'operator'; // Operation role
    }

    public function isInvestor()
    {
        return $this->role === 'investor'; // Investor role (view-only own vehicles)
    }

    public static function ensureInvestorColumnExists(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (!Schema::hasTable('users')) {
                return;
            }

            if (!Schema::hasColumn('users', 'investor_id')) {
                Schema::table('users', function (Blueprint $table) {
                    if (Schema::hasTable('investors')) {
                        $table->foreignId('investor_id')->nullable()->after('location_id')->constrained('investors')->nullOnDelete();
                    } else {
                        $table->unsignedBigInteger('investor_id')->nullable()->after('location_id');
                    }
                });
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to ensure users.investor_id column exists: ' . $e->getMessage());
        }
    }

    public function getOwnedVehicleIds(): array
    {
        if (!$this->isInvestor()) {
            return [];
        }

        static::ensureInvestorColumnExists();

        $investorId = Schema::hasColumn('users', 'investor_id') ? $this->investor_id : null;
        if (!$investorId && !empty($this->email) && Schema::hasTable('investors')) {
            $investorId = Investor::where('email', $this->email)->value('id');
        }

        if (!$investorId) {
            return [];
        }

        return Vehicle::where('ownership_type', 'investor')
            ->where('investor_id', $investorId)
            ->pluck('id')
            ->all();
    }

    public function ownsVehicle(int|Vehicle $vehicle): bool
    {
        $id = $vehicle instanceof Vehicle ? $vehicle->id : $vehicle;
        return in_array((int) $id, array_map('intval', $this->getOwnedVehicleIds()), true);
    }
    
    public function hasRole($role)
    {
        if (is_array($role)) {
            return in_array($this->role, $role);
        }
        return $this->role === $role;
    }
    
    public function canManageUsers()
    {
        return $this->isSuperAdmin(); // Only Super Admin
    }
    
    public function canManageVehicles()
    {
        return $this->isAdmin() || $this->isManager(); // Super Admin, Admin & Sales (edit existing vehicle attributes)
    }

    public function canCreateVehicles()
    {
        return $this->isAdmin(); // Super Admin & Admin
    }

    public function canDeleteVehicles()
    {
        return $this->isSuperAdmin(); // Only Super Admin
    }
    
    public function canViewReports()
    {
        return $this->isAdmin() || $this->isManager() || $this->isInvestor();
    }

    public function canViewFinancials()
    {
        return $this->isAdmin() || $this->isManager() || $this->isInvestor();
    }

    public function canUseAddNew()
    {
        return !$this->isInvestor();
    }

    public function canViewCustomers()
    {
        return !$this->isInvestor();
    }

    public function canViewReminders()
    {
        return !$this->isInvestor();
    }

    public function canManageFuelFills()
    {
        return !$this->isInvestor();
    }

    public function canEditHistory()
    {
        return !$this->isInvestor();
    }

    public function canManageIncomes()
    {
        return $this->isAdmin() || $this->isManager();
    }

    public function canManageServices()
    {
        return $this->isAdmin() || $this->isOperator();
    }

    public function canManageExpenses()
    {
        return $this->isAdmin() || $this->isOperator();
    }

    public function canManageCustomers()
    {
        return $this->isAdmin() || $this->isManager();
    }

    public function canDeleteCustomers()
    {
        return $this->isSuperAdmin(); // Only Super Admin
    }
    
    public function canCreateOrders()
    {
        return $this->isAdmin() || $this->isManager();
    }

    public function canEditOrders()
    {
        return $this->isAdmin() || $this->isManager() || $this->isOperator();
    }

    public function canCompleteOrders()
    {
        return $this->isAdmin(); // Super Admin & Admin
    }

    public function canDeleteOrders()
    {
        return $this->isSuperAdmin(); // Only Super Admin
    }

    public function canManageSettings()
    {
        return $this->isAdmin() || $this->isManager();
    }

    public function canDeleteSettings()
    {
        return $this->isSuperAdmin(); // Only Super Admin can delete Lokasi, Tempat, Setting
    }

    public function canAddServiceTypes()
    {
        return $this->isAdmin() || $this->isManager() || $this->isOperator();
    }
    
    public function canDeleteRecords()
    {
        return $this->isAdmin() || $this->isManager(); // Super Admin, Admin & Sales (e.g. History/Income)
    }
    
    public function isPengelola()
    {
        return $this->user_type === 'Pengelola';
    }

    public function isSopir()
    {
        return $this->user_type === 'Sopir';
    }

    public function hasAccessToVehicle($vehicleId)
    {
        if ($this->isPengelola()) {
            return true; // Pengelola has access to all vehicles
        }

        return $this->vehicles()->where('vehicle_id', $vehicleId)->exists();
    }

    public function isStaff()
    {
        return $this->role === 'staff';
    }

    public function canAccessLocation($locationId)
    {
        // Admin can access all locations
        if ($this->isAdmin()) {
            return true;
        }
        
        // Manager and staff can only access their assigned location
        return $this->location_id == $locationId;
    }

    public function getAvailableLocations()
    {
        if ($this->isAdmin()) {
            return Location::active()->get();
        }
        
        return collect([$this->location]);
    }
}

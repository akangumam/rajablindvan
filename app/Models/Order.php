<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property Carbon|null $completed_at
 */
class Order extends Model
{
    protected $fillable = [
        'vehicle_id',
        'customer_id',
        'rental_type',
        'start_date',
        'end_date',
        'status',
        'completed_at'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function photos()
    {
        return $this->hasMany(OrderPhoto::class)->orderBy('id');
    }

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public function getTotalDaysAttribute(): int
    {
        if (!$this->start_date || !$this->end_date) {
            return 1;
        }

        return max(1, (int) Carbon::parse($this->start_date)->diffInDays(Carbon::parse($this->end_date)));
    }

    public function getTotalPriceAttribute(): float
    {
        $vehicle = $this->vehicle;
        if (!$vehicle) {
            return 0.0;
        }

        $days = $this->total_days;

        if ($this->rental_type === 'Sewa Bulanan' && $vehicle->monthly_rental_rate > 0) {
            $months = max(1, (int) ceil($days / 30));
            return (float) ($vehicle->monthly_rental_rate * $months);
        }

        return (float) (($vehicle->daily_rental_rate ?? 0) * $days);
    }

    public function getRemainingDaysAttribute()
    {
        if ($this->rental_type === 'Sewa Bulanan' && $this->status === self::STATUS_ACTIVE && $this->end_date) {
            $today = Carbon::today();
            $endDate = Carbon::parse($this->end_date)->startOfDay();
            return $today->diffInDays($endDate, false);
        }
        return null;
    }

    public function getStatusColorAttribute()
    {
        if ($this->rental_type === 'Sewa Harian' && $this->status === self::STATUS_ACTIVE) {
            return 'success';
        }

        if ($this->rental_type === 'Sewa Bulanan' && $this->status === self::STATUS_ACTIVE) {
            $remaining = $this->remaining_days;
            if ($remaining < 0) {
                return 'danger';
            } elseif ($remaining <= 7) {
                return 'warning';
            }
            return 'success';
        }

        return 'secondary';
    }

    public function getStatusTextAttribute()
    {
        if ($this->rental_type === 'Sewa Harian' && $this->status === self::STATUS_ACTIVE) {
            return 'Active';
        }

        if ($this->rental_type === 'Sewa Bulanan' && $this->status === self::STATUS_ACTIVE) {
            $remaining = $this->remaining_days;
            if ($remaining < 0) {
                return 'Overdue';
            } elseif ($remaining <= 7) {
                return 'Due Soon (' . $remaining . ' days)';
            }
            return 'Active';
        }

        return ucfirst($this->status);
    }

    /**
     * Find an active order on the same vehicle whose rental period overlaps [$startDate, $endDate].
     */
    public static function findOverlappingActiveOrder(
        int $vehicleId,
        $startDate,
        $endDate,
        ?int $excludeOrderId = null
    ): ?self {
        $start = Carbon::parse($startDate)->toDateString();
        $end   = Carbon::parse($endDate)->toDateString();

        return self::with('customer:id,name')
            ->where('vehicle_id', $vehicleId)
            ->whereRaw('LOWER(status) = ?', [self::STATUS_ACTIVE])
            ->when($excludeOrderId, fn ($q) => $q->where('id', '!=', $excludeOrderId))
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->orderBy('start_date')
            ->first();
    }

    /**
     * Active rental ranges grouped by vehicle ID for form badges and live overlap warnings.
     */
    public static function activeSchedulesByVehicle(?int $excludeOrderId = null): array
    {
        return self::with('customer:id,name')
            ->whereRaw('LOWER(status) = ?', [self::STATUS_ACTIVE])
            ->when($excludeOrderId, fn ($q) => $q->where('id', '!=', $excludeOrderId))
            ->orderBy('start_date')
            ->get()
            ->groupBy('vehicle_id')
            ->map(function ($orders) {
                return $orders->map(fn ($o) => [
                    'id'            => $o->id,
                    'customer_name' => $o->customer->name ?? '-',
                    'rental_type'   => $o->rental_type,
                    'start_date'    => $o->start_date?->format('Y-m-d'),
                    'end_date'      => $o->end_date?->format('Y-m-d'),
                    'start_label'   => $o->start_date?->format('d M Y') ?? '-',
                    'end_label'     => $o->end_date?->format('d M Y') ?? '-',
                ])->values()->all();
            })
            ->all();
    }

    /**
     * Human-readable conflict error message for overlapping active orders.
     */
    public function formatOverlapConflictMessage(): string
    {
        $customer = $this->customer->name ?? 'Customer lain';
        $start    = $this->start_date?->format('d M Y') ?? '-';
        $end      = $this->end_date?->format('d M Y') ?? '-';

        return "Kendaraan ini masih memiliki order aktif (#{$this->id} — {$customer}) pada periode {$start} s/d {$end}. Selesaikan order tersebut terlebih dahulu atau pilih tanggal di luar periode sewa aktif.";
    }
}

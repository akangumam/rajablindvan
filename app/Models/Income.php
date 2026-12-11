<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Income extends Model
{
    protected static bool $paymentMethodColumnChecked = false;

    protected $fillable = [
        'vehicle_id',
        'user_id',
        'customer_id',
        'payment_method',
        'income_date',
        'income_time',
        'odometer',
        'type',
        'amount',
        'notes',
        'attachment',
        // Keep old fields for backward compatibility
        'description',
    ];

    /**
     * Ensure incomes.payment_method column exists on deployments before migrate runs.
     */
    public static function ensurePaymentMethodColumnExists(): void
    {
        if (static::$paymentMethodColumnChecked) {
            return;
        }
        static::$paymentMethodColumnChecked = true;

        try {
            if (Schema::hasTable('incomes') && !Schema::hasColumn('incomes', 'payment_method')) {
                Schema::table('incomes', function (Blueprint $table) {
                    $afterCol = Schema::hasColumn('incomes', 'customer_id') ? 'customer_id' : 'amount';
                    $table->string('payment_method')->nullable()->after($afterCol);
                });
            }
        } catch (\Throwable $e) {
            // Non-fatal fallback
        }
    }

    protected $casts = [
        'income_date' => 'date',
        'odometer' => 'decimal:2',
        'amount' => 'decimal:2'
    ];

    // Relationships
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    // Scopes
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('income_date', [$startDate, $endDate]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property \Illuminate\Support\Carbon|null $expense_date
 * @property \Illuminate\Support\Carbon|null $stnk_expiry_date
 * @property \Illuminate\Support\Carbon|null $kir_expiry_date
 */
class Expense extends Model
{
    protected $fillable = [
        'location_id',
        'vehicle_id',
        'expense_date',
        'expense_time',
        'expense_type',
        'expense_items',
        'place',
        'user_id',
        'odometer',
        'category',
        'subcategory',
        'description',
        'amount',
        'total_cost',
        'vendor',
        'payment_method',
        'receipt_number',
        'is_recurring',
        'recurring_period',
        'attachment',
        'notes',
        'stnk_expiry_date',
        'kir_expiry_date',
        'gps_expiry_date',
        'prev_stnk_expiry_date',
        'prev_kir_expiry_date',
        'prev_gps_expiry_date',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'expense_items' => 'array',
        'stnk_expiry_date' => 'date',
        'kir_expiry_date' => 'date',
        'gps_expiry_date' => 'date',
        'prev_stnk_expiry_date' => 'date',
        'prev_kir_expiry_date' => 'date',
        'prev_gps_expiry_date' => 'date',
        'odometer' => 'decimal:2',
        'amount' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'is_recurring' => 'boolean'
    ];

    // Relationships
    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereYear('expense_date', now()->year)
                    ->whereMonth('expense_date', now()->month);
    }

    public function scopeThisYear($query)
    {
        return $query->whereYear('expense_date', now()->year);
    }

    public function scopeRecurring($query)
    {
        return $query->where('is_recurring', true);
    }

    // Helper methods
    public static function getCategories(): array
    {
        return [
            'Fuel' => 'Bahan Bakar',
            'Maintenance' => 'Perawatan',
            'Insurance' => 'Asuransi',
            'Tax' => 'Pajak',
            'Parking' => 'Parkir',
            'Toll' => 'Tol',
            'Fine' => 'Denda',
            'Accessories' => 'Aksesoris',
            'Other' => 'Lainnya'
        ];
    }

    public function getCategoryLabelAttribute(): string
    {
        $categories = self::getCategories();
        return $categories[$this->category] ?? $this->category;
    }

    /**
     * Return the primary transaction title (first expense item name, never notes/comments).
     */
    public function getPrimaryTitle(): string
    {
        $items = $this->getNormalizedItems();
        if (!empty($items) && !empty($items[0]['name'])) {
            return (string) $items[0]['name'];
        }

        $raw = trim((string) ($this->category ?? $this->expense_type ?? ''));
        if ($raw !== '') {
            $first = trim((string) (explode(',', $raw)[0] ?? ''));
            if ($first !== '') {
                return $first;
            }
        }

        return 'Pengeluaran';
    }

    /**
     * Return normalized itemized expense breakdown rows [['name' => string, 'price' => float|null], ...].
     *
     * @return array<int, array{name: string, price: ?float}>
     */
    public function getNormalizedItems(): array
    {
        $items = [];

        if (is_array($this->expense_items) && !empty($this->expense_items)) {
            foreach ($this->expense_items as $raw) {
                $name = trim((string) ($raw['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $hasPrice = isset($raw['price']) && $raw['price'] !== '' && $raw['price'] !== null;
                $items[] = [
                    'name'  => $name,
                    'price' => $hasPrice ? (float) $raw['price'] : null,
                ];
            }
        }

        if (empty($items)) {
            $categoryText = trim((string) ($this->category ?? $this->expense_type ?? ''));
            if ($categoryText !== '') {
                $parts = array_values(array_filter(array_map('trim', explode(',', $categoryText))));
                $totalAmount = (float) ($this->amount ?? $this->total_cost ?? 0);
                foreach ($parts as $part) {
                    $items[] = [
                        'name'  => $part,
                        'price' => count($parts) === 1 ? $totalAmount : null,
                    ];
                }
            }
        }

        return $items;
    }
}

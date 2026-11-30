<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;

class ServiceType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'is_active',
        'is_system'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_system' => 'boolean',
    ];

    /**
     * Scope untuk data yang aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Ensure is_system column and 'Ganti Oli' default system record exist.
     */
    public static function ensureSystemDefaults(): void
    {
        try {
            if (!Schema::hasColumn('service_types', 'is_system')) {
                Schema::table('service_types', function (Blueprint $table) {
                    $table->boolean('is_system')->default(false)->after('is_active');
                });
            }

            $existing = DB::table('service_types')
                ->whereRaw('LOWER(name) = ?', ['ganti oli'])
                ->first();

            if ($existing) {
                if (!$existing->is_system || !$existing->is_active) {
                    DB::table('service_types')->where('id', $existing->id)->update([
                        'name'       => 'Ganti Oli',
                        'is_active'  => true,
                        'is_system'  => true,
                        'updated_at' => now(),
                    ]);
                }
            } else {
                DB::table('service_types')->insert([
                    'name'        => 'Ganti Oli',
                    'description' => 'System default service type untuk monitoring ganti oli',
                    'is_active'   => true,
                    'is_system'   => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('Failed ensuring ServiceType system defaults: ' . $e->getMessage());
        }
    }
}

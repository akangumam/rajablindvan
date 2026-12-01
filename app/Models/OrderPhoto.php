<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

class OrderPhoto extends Model
{
    protected $fillable = [
        'order_id',
        'file_path',
        'original_name',
        'caption',
        'uploaded_by',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->file_path);
    }

    /**
     * Ensure order_photos table exists even if migration has not been run manually yet.
     */
    public static function ensureTableExists(): bool
    {
        if (Schema::hasTable('order_photos')) {
            return true;
        }

        try {
            Artisan::call('migrate', ['--force' => true]);
            if (Schema::hasTable('order_photos')) {
                return true;
            }
        } catch (\Throwable $e) {
            Log::warning('Auto migrate order_photos failed: ' . $e->getMessage());
        }

        try {
            Schema::create('order_photos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
                $table->string('file_path');
                $table->string('original_name')->nullable();
                $table->string('caption')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
            return true;
        } catch (\Throwable $e) {
            Log::warning('Creating order_photos table failed: ' . $e->getMessage());
            return false;
        }
    }
}

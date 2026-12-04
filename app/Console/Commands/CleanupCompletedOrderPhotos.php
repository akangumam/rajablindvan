<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderPhoto;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CleanupCompletedOrderPhotos extends Command
{
    protected $signature = 'orders:cleanup-photos
                            {--days=90 : Hapus foto serah terima dari order completed lebih dari N hari}
                            {--dry-run : Simulasikan tanpa menghapus file/record}';

    protected $description = 'Delete handover photos of completed orders older than 90 days while keeping all order history intact';

    public function handle(): int
    {
        if (!OrderPhoto::ensureTableExists()) {
            $this->info('Table order_photos not ready, skipping.');
            return 0;
        }

        $days   = max(1, (int) $this->option('days'));
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = Carbon::now()->subDays($days);

        $orders = Order::with('photos')
            ->whereRaw('LOWER(status) = ?', [Order::STATUS_COMPLETED])
            ->whereRaw('COALESCE(completed_at, end_date, updated_at) <= ?', [$cutoff])
            ->whereHas('photos')
            ->get();

        $deletedOrders = 0;
        $deletedPhotos = 0;
        $freedBytes    = 0;

        foreach ($orders as $order) {
            $deletedOrders++;
            foreach ($order->photos as $photo) {
                $path = $photo->file_path;
                $size = 0;
                if ($path && Storage::disk('public')->exists($path)) {
                    $size = (int) Storage::disk('public')->size($path);
                    if (!$dryRun) {
                        Storage::disk('public')->delete($path);
                    }
                }
                if (!$dryRun) {
                    $photo->delete();
                }
                $deletedPhotos++;
                $freedBytes += $size;
            }
        }

        $freedMb = number_format($freedBytes / 1048576, 2);
        $prefix  = $dryRun ? '[DRY RUN] ' : '';
        $summary = "{$prefix}Cleaned {$deletedPhotos} handover photo(s) from {$deletedOrders} completed order(s) older than {$days} days (~{$freedMb} MB freed). Order history records remain intact.";

        $this->info($summary);
        if (!$dryRun && $deletedPhotos > 0) {
            Log::info($summary);
        }

        return 0;
    }
}

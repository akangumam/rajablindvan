<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AutoCompleteOrders extends Command
{
    protected $signature = 'orders:auto-complete';
    protected $description = 'Disabled: expired active orders remain active as LEWAT JATUH TEMPO until manually completed';

    public function handle()
    {
        $this->info('Auto-complete is disabled. Expired active orders stay as "LEWAT JATUH TEMPO" until manually completed via the Complete Order action button.');

        return 0;
    }
}

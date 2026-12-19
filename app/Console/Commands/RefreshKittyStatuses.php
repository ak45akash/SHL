<?php

namespace App\Console\Commands;

use App\Services\KittyService;
use Illuminate\Console\Command;

class RefreshKittyStatuses extends Command
{
    protected $signature = 'kitty:refresh-status';

    protected $description = 'Mark overdue kitty installments and send due reminders';

    public function handle(KittyService $kitty): int
    {
        $count = $kitty->refreshStatuses();
        $this->info("Overdue installments updated: {$count}");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class CancelPendingOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:cancel-pending {--minutes=30}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cancel pending orders older than the given minutes and restore their stock';

    /**
     * Execute the console command.
     */
    public function handle(OrderService $orderService): int
    {
        $count = $orderService->cancelPendingOlderThan((int) $this->option('minutes'));

        $this->info("Cancelled {$count} pending order(s).");

        return self::SUCCESS;
    }
}

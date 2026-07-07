<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class CancelExpiredOrders extends Command
{
    protected $signature = 'app:cancel-expired-orders';
    protected $description = 'Cancel QRIS orders that have expired (5 min timeout)';

    public function handle()
    {
        $expired = Order::where('payment_method', 'qris')
            ->where('payment_status', 'unpaid')
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<', now())
            ->update(['status' => 'cancelled']);

        if ($expired > 0) {
            $this->info("Cancelled {$expired} expired QRIS order(s).");
        }

        return 0;
    }
}

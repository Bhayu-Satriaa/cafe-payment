<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CancelExpiredOrders
{
    public function handle(Request $request, Closure $next)
    {
        // Cancel all customer orders past payment deadline (QRIS & cash).
        // Throttle: jalankan query ini maksimal sekali per 30 detik (cache lock
        // atomic), bukan di setiap request — kalau tidak, UPDATE ini menambah
        // latensi 1-2 detik ke SETIAP klik/aksi/polling di VPS.
        if (Cache::add('cancel-expired-orders:lock', 1, 30)) {
            Order::where('status', 'pending')
                ->where('payment_status', 'unpaid')
                ->whereNotNull('payment_expires_at')
                ->where('payment_expires_at', '<', now())
                ->update(['status' => 'cancelled']);
        }

        return $next($request);
    }
}

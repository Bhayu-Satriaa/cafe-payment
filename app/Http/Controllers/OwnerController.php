<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Models\Menu;
use App\Models\OrderItem;
use App\Models\QrisSetting;
use App\Models\AuditLog;
use App\Models\Table;
use App\Models\PlatformInvoice;
use App\Models\SuperadminBillingSetting;
use App\Services\QrisGenerator;
use App\Services\ImageProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Zxing\QrReader;

class OwnerController extends Controller
{
    public function dashboard()
    {
        $userId = auth()->id();
        $cashierIds = User::where('owner_id', $userId)->orWhere('id', $userId)->pluck('id');

        // Revenue stats
        $todayRevenue = Order::where('status', 'completed')
          ->whereDate('created_at', today())
          ->sum('total');

        $todayFee = Order::where('status', 'completed')
            ->whereDate('created_at', today())
            ->sum('unique_code');

        $weekRevenue = Order::where('status', 'completed')
            ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->sum('total');

        $weekFee = Order::where('status', 'completed')
            ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->sum('unique_code');

        $monthRevenue = Order::where('status', 'completed')
            ->whereMonth('created_at', now()->month)
            ->sum('total');

        $monthFee = Order::where('status', 'completed')
            ->whereMonth('created_at', now()->month)
            ->sum('unique_code');

        // Daily chart data (last 7 days)
        // Data sudah disimpan dalam timezone lokal (setelah SQL patch), baca langsung.
        $dateFunc = match(DB::getDriverName()) {
            'sqlite' => "date(created_at)",
            'pgsql'  => "created_at::date",
            default  => "DATE(created_at)",
        };
        $dailyRevenue = Order::where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->select(
                DB::raw("$dateFunc as date"),
                DB::raw('SUM(total) as revenue'),
                DB::raw('COUNT(*) as count')
            )
            ->groupBy(DB::raw($dateFunc))
            ->orderBy(DB::raw($dateFunc))
            ->get();

        // Payment method stats
        $paymentStats = Order::where('status', 'completed')
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(total) as total'))
            ->groupBy('payment_method')
            ->get();

        // Today's orders
        $todayOrders = Order::whereDate('created_at', today())
            ->where('status', 'completed')
            ->with(['table', 'items.menu'])
            ->latest()
            ->limit(10)
            ->get();

        return view('owner.dashboard', compact(
            'todayRevenue', 'todayFee', 'weekRevenue', 'weekFee', 'monthRevenue', 'monthFee',
            'dailyRevenue', 'paymentStats', 'todayOrders'
        ));
    }

    public function reports(Request $request)
    {
        $query = Order::with(['table', 'items.menu', 'items.addons'])
            ->where('status', 'completed');

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $orders = $query->latest()->paginate(20)->withQueryString();

        // Summary
        $summaryQuery = clone $query;
        $totalRevenue = (int) $summaryQuery->sum('total');
        $totalFee     = (int) $summaryQuery->sum('unique_code');
        $summary = [
            'total_orders'  => $summaryQuery->count(),
            'total_revenue' => $totalRevenue,
            'total_fee'     => $totalFee,
            'gross_revenue' => $totalRevenue + $totalFee,
            'avg_order'     => $summaryQuery->avg('total') ?? 0,
        ];

        return view('owner.reports', compact('orders', 'summary'));
    }

    public function exportReports(Request $request)
    {
        $query = Order::with(['table', 'items.menu', 'items.addons'])->where('status', 'completed');

        if ($request->filled('date_from')) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to')) $query->whereDate('created_at', '<=', $request->date_to);

        $orders = $query->latest()->get();

        $filename = 'laporan-keuangan-' . now()->format('Ymd-His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}",
        ];

        $callback = function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Order', 'Meja', 'Items', 'Total', 'Fee', 'Gross', 'Metode', 'Tanggal']);

            foreach ($orders as $order) {
                $items = $order->items->map(function ($i) {
                    $label = ($i->item_name ?? $i->menu?->name ?? '?');
                    if ($i->size) $label .= ' ('.$i->size.')';
                    $addons = $i->addons->pluck('name')->implode('+');
                    if ($addons) $label .= ' +'.$addons;
                    return "{$i->quantity}x {$label}";
                })->implode('; ');
                fputcsv($handle, [
                    $order->order_number,
                    $order->table?->code,
                    $items,
                    $order->total,
                    $order->unique_code,
                    $order->total + $order->unique_code,
                    $order->payment_method,
                    $order->created_at->format('d M Y H:i'),
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportReportsPdf(Request $request)
    {
        $query = Order::with(['table', 'items.menu', 'items.addons'])->where('status', 'completed');

        if ($request->filled('date_from')) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to')) $query->whereDate('created_at', '<=', $request->date_to);

        $orders = $query->latest()->get();

        // Calculate summary
        $totalRevenue = $orders->sum('total');
        $totalFee = $orders->sum('unique_code');
        $summary = [
            'total_orders' => $orders->count(),
            'total_revenue' => $totalRevenue,
            'total_fee' => $totalFee,
            'gross_revenue' => $totalRevenue + $totalFee,
            'avg_order' => $orders->count() > 0 ? $totalRevenue / $orders->count() : 0,
        ];

        $dateFrom = $request->date_from ? \Carbon\Carbon::parse($request->date_from)->format('d M Y') : null;
        $dateTo = $request->date_to ? \Carbon\Carbon::parse($request->date_to)->format('d M Y') : null;

        return view('owner.reports-pdf', compact('orders', 'summary', 'dateFrom', 'dateTo'));
    }

    public function trendMenu(Request $request)
    {
        $days = (int) $request->get('days', 30);

        // Top menu items
        $topMenus = OrderItem::select(
            'menu_id',
            DB::raw('SUM(quantity) as total_qty'),
            DB::raw('SUM(quantity * price) as total_revenue')
        )
            ->whereHas('order', fn($q) => $q->where('status', 'completed')
                ->where('created_at', '>=', now()->subDays($days)))
            ->with('menu')
            ->groupBy('menu_id')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        // Top add-ons
        $topAddons = \App\Models\OrderItemAddon::select(
            'add_on_id',
            DB::raw('COUNT(*) as total_count'),
            DB::raw('SUM(price) as total_revenue')
        )
            ->whereHas('orderItem.order', fn($q) => $q->where('status', 'completed')
                ->where('created_at', '>=', now()->subDays($days)))
            ->with('addOn')
            ->groupBy('add_on_id')
            ->orderByDesc('total_count')
            ->limit(10)
            ->get();

        // Peak hours — data sudah dalam timezone lokal (setelah SQL patch), baca langsung.
        $hourFunc = match(DB::getDriverName()) {
            'sqlite' => "strftime('%H', created_at)",
            'pgsql'  => "EXTRACT(HOUR FROM created_at)::int",
            default  => "HOUR(created_at)",
        };
        $peakHours = Order::where('status', 'completed')
            ->where('created_at', '>=', now()->subDays($days))
            ->select(DB::raw("$hourFunc as hour"), DB::raw('COUNT(*) as count'))
            ->groupBy(DB::raw($hourFunc))
            ->orderBy('hour')
            ->get();

        // Category breakdown
        $categoryStats = OrderItem::whereHas('order', fn($q) => $q->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays($days)))
            ->join('menus', 'order_items.menu_id', '=', 'menus.id')
            ->select('menus.category', DB::raw('SUM(order_items.quantity) as total_qty'), DB::raw('SUM(order_items.quantity * order_items.price) as total_revenue'))
            ->groupBy('menus.category')
            ->get();

        return view('owner.trend-menu', compact('topMenus', 'topAddons', 'peakHours', 'categoryStats', 'days'));
    }

    public function hpp(Request $request)
    {
        $query = OrderItem::whereHas('order', fn($q) =>
            $q->where('status', 'completed')
        )->with('menu');

        if ($request->filled('date_from')) {
            $query->whereHas('order', fn($q) =>
                $q->whereDate('created_at', '>=', $request->date_from)
            );
        }
        if ($request->filled('date_to')) {
            $query->whereHas('order', fn($q) =>
                $q->whereDate('created_at', '<=', $request->date_to)
            );
        }

        $items = $query->get();

        // Summary
        $totalRevenue = $items->sum(fn($i) => $i->subtotal);
        $totalHpp = $items->sum(fn($i) => ($i->menu?->cost ?? 0) * $i->quantity);
        $grossProfit = $totalRevenue - $totalHpp;
        $hppPercentage = $totalRevenue > 0 ? round(($totalHpp / $totalRevenue) * 100, 1) : 0;

        // Per-menu breakdown
        $menuStats = $items->groupBy('menu_id')->map(function($grouped) {
            $menu = $grouped->first()->menu;
            $qty = $grouped->sum('quantity');
            $revenue = $grouped->sum(fn($i) => $i->subtotal);
            $unitCost = (float) ($menu->cost ?? 0);
            $totalCost = $unitCost * $qty;
            $profit = $revenue - $totalCost;
            return [
                'name' => $menu->name ?? 'Unknown',
                'qty' => $qty,
                'revenue' => $revenue,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'profit' => $profit,
                'margin' => $revenue > 0 ? round(($profit / $revenue) * 100, 1) : 0,
            ];
        })->sortByDesc('total_cost');

        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;

        return view('owner.hpp', compact(
            'totalRevenue', 'totalHpp', 'grossProfit', 'hppPercentage',
            'menuStats', 'dateFrom', 'dateTo'
        ));
    }

    public function qrisIndex()
    {
        $activeQris = QrisSetting::where('owner_id', auth()->id())
            ->where('is_active', true)
            ->latest()
            ->first();

        return view('owner.qris', compact('activeQris'));
    }

    public function qrisUpload(Request $request)
    {
        $request->validate([
            'qris_image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'merchant_name' => 'nullable|string|max:255',
        ]);

        $file = $request->file('qris_image');
        $path = $file->store('qris', 'public');
        $fullPath = Storage::disk('public')->path($path);

        $payload = null;
        try {
            $scanPath = $this->resizeForQrScan($fullPath);
            $qrReader = new QrReader($scanPath);
            $payload = $qrReader->text();
            if ($scanPath !== $fullPath) {
                @unlink($scanPath);
            }
        } catch (\Exception $e) {
        }

        if (!$payload || empty(trim($payload))) {
            Storage::disk('public')->delete($path);
            return back()->with('error', 'Gagal membaca QR code dari gambar. Pastikan gambar berisi QRIS QR code yang jelas.');
        }

        if (!QrisGenerator::validatePayload($payload)) {
            Storage::disk('public')->delete($path);
            return back()->with('error', 'QR code bukan QRIS yang valid. Pastikan mengupload gambar QRIS dari acquirer (bukan QR WiFi, QR URL, dll).');
        }

        $existing = QrisSetting::where('owner_id', auth()->id())->first();

        if ($existing && $existing->image_path) {
            Storage::disk('public')->delete($existing->image_path);
        }

        $data = [
            'owner_id' => auth()->id(),
            'image_path' => $path,
            'payload' => $payload,
            'merchant_name' => $request->merchant_name,
            'is_active' => true,
        ];

        if ($existing) {
            $existing->update($data);
        } else {
            QrisSetting::create($data);
        }

        AuditLog::log(auth()->user(), 'upload_qris', 'qris_setting', null, 'Upload QRIS baru');

        return back()->with('success', 'QRIS berhasil diperbarui!');
    }

    private function resizeForQrScan(string $path, int $maxDim = 1024): string
    {
        [$w, $h, $type] = getimagesize($path);

        if ($w <= $maxDim && $h <= $maxDim) {
            return $path;
        }

        $scale = $maxDim / max($w, $h);
        $nw = (int) round($w * $scale);
        $nh = (int) round($h * $scale);

        $src = match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => imagecreatefrompng($path),
            default        => null,
        };

        if (!$src) {
            return $path;
        }

        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($src);

        $tmp = tempnam(sys_get_temp_dir(), 'qris_') . '.jpg';
        imagejpeg($dst, $tmp, 90);
        imagedestroy($dst);

        return $tmp;
    }

    public function settings()
    {
        $owner = auth()->user();
        $previewCode = Table::where('code', '!=', 'TAKEAWAY')->first()?->code;
        return view('owner.settings', compact('owner', 'previewCode'));
    }

    public function settingsUpdate(Request $request)
    {
        $request->validate([
            'restaurant_name'    => 'required|string|max:255',
            'cafe_logo'          => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'cafe_address'       => 'nullable|string|max:300',
            'cafe_wifi'          => 'nullable|string|max:100',
            'notification_tone'  => 'required|in:sound,none',
            'theme_color'        => 'nullable|regex:/^#[0-9a-fA-F]{6}$/',
            'qr_theme'           => 'nullable|in:classic,minimal,color',
            'qr_size'            => 'nullable|in:compact,standard,tall,banner',
            'landing_tagline'    => 'nullable|string|max:80',
            'landing_heading'    => 'nullable|string|max:60',
            'landing_description'=> 'nullable|string|max:200',
            'landing_subline'    => 'nullable|string|max:120',
            'landing_quote'      => 'nullable|string|max:120',
            'timezone'           => 'nullable|in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura',
            'open_time'          => 'nullable|regex:/^\d{2}:\d{2}$/',
            'close_time'         => 'nullable|regex:/^\d{2}:\d{2}$/',
            'qris_timeout'       => 'nullable|integer|min:5|max:180',
            'cash_timeout'       => 'nullable|integer|min:0|max:480',
        ]);

        $owner = auth()->user();
        $data = [
            'restaurant_name'    => $request->restaurant_name,
            'cafe_address'       => $request->cafe_address ?: null,
            'cafe_wifi'          => $request->cafe_wifi ?: null,
            'notification_tone'  => $request->notification_tone,
            'theme_color'        => $request->theme_color ?? '#b45309',
            'qr_theme'           => $request->qr_theme ?? 'classic',
            'qr_size'            => $request->qr_size  ?? 'standard',
            'landing_tagline'    => $request->landing_tagline ?: null,
            'landing_heading'    => $request->landing_heading ?: null,
            'landing_description'=> $request->landing_description ?: null,
            'landing_subline'    => $request->landing_subline ?: null,
            'landing_quote'      => $request->landing_quote ?: null,
            'timezone'           => $request->timezone ?? 'Asia/Jakarta',
            'open_time'          => $request->open_time ?: null,
            'close_time'         => $request->close_time ?: null,
            'qris_timeout'       => (int) ($request->qris_timeout ?? 30),
            'cash_timeout'       => (int) ($request->cash_timeout ?? 0),
        ];

        if ($request->hasFile('cafe_logo')) {
            if ($owner->cafe_logo) {
                Storage::disk('public')->delete($owner->cafe_logo);
            }
            $data['cafe_logo'] = ImageProcessor::store($request->file('cafe_logo'), 'logos', 512, 80);
        }

        $owner->update($data);

        AuditLog::log($owner, 'updated', 'user', $owner->id, 'Update pengaturan cafe');

        return back()->with('success', 'Pengaturan berhasil disimpan!');
    }

    public function billing()
    {
        $owner = auth()->user();
        $this->generateMissingInvoices($owner);

        $invoices = PlatformInvoice::where('owner_id', $owner->id)
            ->where('period_month', '<', now()->format('Y-m'))
            ->orderByDesc('period_month')
            ->get();

        // Preview bulan berjalan — masih akumulasi, belum final, belum bisa dibayar.
        // Akan jadi tagihan resmi (bisa dibayar) di awal bulan berikutnya.
        $currentAmount = Order::where('status', 'completed')
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->sum('unique_code');
        $currentMonth = new PlatformInvoice([
            'owner_id'     => $owner->id,
            'period_month' => now()->format('Y-m'),
            'amount'       => max(0, (int) $currentAmount),
            'status'       => 'running',
        ]);

        $billingSetting = SuperadminBillingSetting::current();

        return view('owner.billing', compact('invoices', 'currentMonth', 'billingSetting'));
    }

    public function billingQr(PlatformInvoice $invoice)
    {
        if ($invoice->owner_id !== auth()->id()) abort(403);

        $billingSetting = SuperadminBillingSetting::current();
        if (!$billingSetting || empty($billingSetting->qris_payload)) {
            return response()->json(['error' => 'QRIS billing belum dikonfigurasi oleh superadmin.'], 422);
        }

        try {
            $generator = new QrisGenerator(null, $billingSetting->qris_payload);
            $qr = $generator->generate((float) $invoice->amount);
            return response()->json(['qr' => $qr, 'amount' => $invoice->amount]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function billingPay(PlatformInvoice $invoice)
    {
        if ($invoice->owner_id !== auth()->id()) abort(403);
        if ($invoice->status !== 'unpaid') return back()->with('error', 'Invoice sudah dibayar.');

        $invoice->update(['status' => 'paid', 'paid_at' => now()]);
        AuditLog::log(auth()->user(), 'billing_paid', 'platform_invoice', $invoice->id,
            "Owner konfirmasi bayar tagihan {$invoice->period_month}");

        return back()->with('success', 'Pembayaran dikonfirmasi. Menunggu verifikasi superadmin.');
    }

    private function generateMissingInvoices(User $owner): void
    {
        $start = $owner->created_at->copy()->startOfMonth();
        $last  = now()->subMonth()->startOfMonth();

        if ($start->gt($last)) return;

        $existing = PlatformInvoice::where('owner_id', $owner->id)->pluck('period_month')->flip();

        for ($m = $start->copy(); $m->lte($last); $m->addMonth()) {
            $key = $m->format('Y-m');
            if ($existing->has($key)) continue;

            $amount = Order::where('status', 'completed')
                ->whereYear('created_at', $m->year)
                ->whereMonth('created_at', $m->month)
                ->sum('unique_code');

            PlatformInvoice::create([
                'owner_id'     => $owner->id,
                'period_month' => $key,
                'amount'       => max(0, (int) $amount),
                'status'       => 'unpaid',
            ]);
        }
    }

    public function cashiers()
    {
        $cashiers = User::where('owner_id', auth()->id())
            ->whereIn('role', ['cashier', 'kitchen'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('owner.cashiers', compact('cashiers'));
    }

    public function cashierStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:cashier,kitchen',
            'station' => 'nullable|in:bar,kitchen,all',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => $request->role,
            'station' => $request->role === 'kitchen' ? ($request->station ?? 'all') : null,
            'owner_id' => auth()->id(),
            'is_active' => true,
        ]);

        AuditLog::log(auth()->user(), 'created', 'user', $user->id,
            "Karyawan baru: {$user->name} ({$user->role})");

        return back()->with('success', "{$user->name} berhasil ditambahkan!");
    }

    public function cashierToggle(User $user)
    {
        if ($user->owner_id !== auth()->id() && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Bukan kasir Anda.');
        }

        $user->update(['is_active' => !$user->is_active]);
        return back()->with('success', "Kasir {$user->name} di-" . ($user->is_active ? 'aktifkan' : 'nonaktifkan'));
    }

    public function cashierUpdate(Request $request, User $user)
    {
        if ($user->owner_id !== auth()->id()) {
            return back()->with('error', 'Bukan kasir Anda.');
        }

        $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role'  => 'required|in:cashier,kitchen',
            'station' => 'nullable|in:bar,kitchen,all',
        ]);

        $old = $user->only(['name', 'email', 'role', 'station']);
        $user->name = $request->name;
        $user->email = $request->email;
        $user->role = $request->role;
        $user->station = $request->role === 'kitchen' ? ($request->station ?? 'all') : null;
        $user->save();

        AuditLog::log(auth()->user(), 'updated', 'user', $user->id,
            "Edit karyawan {$user->name}", $old, $user->only(['name', 'email', 'role', 'station']));

        return back()->with('success', "{$user->name} berhasil diperbarui!");
    }

    public function cashierResetPassword(Request $request, User $user)
    {
        if ($user->owner_id !== auth()->id() && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Bukan kasir Anda.');
        }

        $request->validate(['password' => 'required|string|min:8']);
        $user->update(['password' => $request->password]);

        return back()->with('success', "Password {$user->name} berhasil direset.");
    }

    public function cashierDestroy(User $user)
    {
        if ($user->owner_id !== auth()->id()) {
            abort(403);
        }

        if ($user->is_active) {
            return back()->with('error', 'Nonaktifkan karyawan terlebih dahulu sebelum menghapus.');
        }

        $name = $user->name;
        $user->forceDelete();

        return back()->with('success', "{$name} berhasil dihapus.");
    }
}

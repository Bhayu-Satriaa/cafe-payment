<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Order;
use App\Models\AuditLog;
use App\Models\PlatformInvoice;
use App\Models\SuperadminBillingSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class SuperAdminController extends Controller
{
    public function dashboard()
    {
        $completedBase = Order::where('status', 'completed');

        $stats = [
            'total_owners'   => User::where('role', 'owner')->count(),
            'total_cashiers' => User::where('role', 'cashier')->count(),
            'total_orders'   => Order::count(),
            'total_revenue'  => (clone $completedBase)->sum('total'),
            'total_fee'      => (clone $completedBase)->sum('unique_code'),
            'today_orders'   => Order::whereDate('created_at', today())->count(),
            'today_revenue'  => (clone $completedBase)->whereDate('created_at', today())->sum('total'),
            'today_fee'      => (clone $completedBase)->whereDate('created_at', today())->sum('unique_code'),
            'month_revenue'  => (clone $completedBase)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('total'),
            'month_fee'      => (clone $completedBase)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('unique_code'),
            'month_orders'   => Order::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
        ];

        $recentOrders = Order::with(['table', 'items.menu'])
            ->where('status', 'completed')
            ->latest()
            ->limit(10)
            ->get();

        return view('superadmin.dashboard', compact('stats', 'recentOrders'));
    }

    public function owners()
    {
        $owner = User::where('role', 'owner')->withCount('cashiers')->first();
        $qris = $owner ? \App\Models\QrisSetting::where('owner_id', $owner->id)->where('is_active', true)->first() : null;
        return view('superadmin.owners', compact('owner', 'qris'));
    }

    public function storeOwner(Request $request)
    {
        if (User::where('role', 'owner')->exists()) {
            return back()->with('error', 'Owner sudah ada.');
        }

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => $request->password,
            'role'      => 'owner',
            'is_active' => true,
        ]);

        AuditLog::log(auth()->user(), 'created', 'user', $user->id, "Owner baru: {$user->name}");

        return back()->with('success', "Owner {$user->name} berhasil dibuat!");
    }

    public function updateOwner(Request $request, User $user)
    {
        if (!$user->isOwner()) {
            return back()->with('error', 'User ini bukan Owner.');
        }

        $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => 'required|email|unique:users,email,' . $user->id,
            'restaurant_name' => 'nullable|string|max:255',
        ]);

        $old = $user->only(['name', 'email', 'restaurant_name']);
        $user->update($request->only(['name', 'email', 'restaurant_name']));

        AuditLog::log(auth()->user(), 'updated', 'user', $user->id,
            "Edit Owner {$user->name}", $old, $user->only(['name', 'email', 'restaurant_name']));

        return back()->with('success', 'Data owner berhasil diperbarui!');
    }

    public function toggleOwner(User $user)
    {
        if (!$user->isOwner()) {
            return back()->with('error', 'User ini bukan Owner.');
        }

        $user->update(['is_active' => !$user->is_active]);
        AuditLog::log(auth()->user(), 'updated', 'user', $user->id,
            "Owner {$user->name} di-" . ($user->is_active ? 'aktifkan' : 'nonaktifkan'));

        return back()->with('success', "Owner {$user->name} " . ($user->is_active ? 'diaktifkan' : 'dinonaktifkan'));
    }

    public function resetOwnerPassword(Request $request, User $user)
    {
        $request->validate(['password' => 'required|string|min:8']);

        $user->update(['password' => $request->password]);
        AuditLog::log(auth()->user(), 'reset_password', 'user', $user->id,
            "Password Owner {$user->name} direset");

        return back()->with('success', "Password untuk {$user->name} berhasil direset.");
    }

    public function transactions(Request $request)
    {
        $query = Order::with(['table', 'items.menu', 'items.addons'])
            ->where('status', 'completed');

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        $orders = $query->latest()->paginate(20)->withQueryString();

        $summary = [
            'total' => Order::count(),
            'completed' => Order::where('status', 'completed')->count(),
            'revenue' => Order::where('status', 'completed')->sum('total'),
            'pending' => Order::where('status', 'pending')->count(),
        ];

        return view('superadmin.transactions', compact('orders', 'summary'));
    }

    public function exportTransactions(Request $request)
    {
        $query = Order::with(['table', 'items.menu', 'items.addons']);

        if ($request->filled('date_from')) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to')) $query->whereDate('created_at', '<=', $request->date_to);

        $orders = $query->whereIn('status', ['completed', 'cancelled'])->latest()->get();

        $filename = 'transactions-' . now()->format('Ymd-His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}",
        ];

        $callback = function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Order Number', 'Status', 'Payment Method', 'Payment Status',
                'Total', 'Unique Code', 'Gross Total', 'Meja',
                'Tanggal', 'Items', 'Notes'
            ]);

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
                    $order->status,
                    $order->payment_method,
                    $order->payment_status,
                    $order->total,
                    $order->unique_code,
                    $order->total + $order->unique_code,
                    $order->table?->code,
                    $order->created_at->format('d M Y H:i'),
                    $items,
                    $order->notes,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function billing(Request $request)
    {
        $invoices = PlatformInvoice::with('owner')
            ->orderByDesc('period_month')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        // Preview bulan berjalan per owner aktif — belum final, belum bisa dibayar.
        $currentAmount = Order::where('status', 'completed')
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->sum('unique_code');
        $running = User::where('role', 'owner')->where('is_active', true)->get()->map(function ($owner) use ($currentAmount) {
            $inv = new PlatformInvoice([
                'owner_id'     => $owner->id,
                'period_month' => now()->format('Y-m'),
                'amount'       => max(0, (int) $currentAmount),
                'status'       => 'running',
            ]);
            $inv->setRelation('owner', $owner);
            return $inv;
        });

        $setting = SuperadminBillingSetting::current();

        $stats = [
            'total_unpaid'   => PlatformInvoice::where('status', 'unpaid')->sum('amount'),
            'total_paid'     => PlatformInvoice::where('status', 'paid')->sum('amount'),
            'total_verified' => PlatformInvoice::where('status', 'verified')->sum('amount'),
        ];

        return view('superadmin.billing', compact('invoices', 'running', 'setting', 'stats'));
    }

    public function billingSettingUpdate(Request $request)
    {
        $request->validate([
            'qris_image'   => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'merchant_name'=> 'nullable|string|max:255',
            'instructions' => 'nullable|string|max:1000',
        ]);

        $setting = SuperadminBillingSetting::current() ?? new SuperadminBillingSetting();

        if ($request->hasFile('qris_image')) {
            if ($setting->qris_image_path) {
                Storage::disk('public')->delete($setting->qris_image_path);
            }
            $path = $request->file('qris_image')->store('billing-qris', 'public');
            $setting->qris_image_path = $path;

            // Try to read QRIS payload
            try {
                $fullPath = Storage::disk('public')->path($path);
                $qrReader = new \Zxing\QrReader($fullPath);
                $payload = $qrReader->text();
                if ($payload && \App\Services\QrisGenerator::validatePayload($payload)) {
                    $setting->qris_payload = $payload;
                }
            } catch (\Exception $e) {
                $setting->qris_payload = null;
            }
        }

        $setting->merchant_name = $request->merchant_name;
        $setting->instructions  = $request->instructions;
        $setting->save();

        AuditLog::log(auth()->user(), 'updated', 'superadmin_billing_setting', $setting->id,
            'Update pengaturan QRIS billing platform');

        return back()->with('success', 'Pengaturan billing berhasil disimpan!');
    }

    public function billingVerify(PlatformInvoice $invoice)
    {
        if ($invoice->status !== 'paid') {
            return back()->with('error', 'Invoice belum dikonfirmasi oleh owner.');
        }

        $invoice->update([
            'status'      => 'verified',
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        AuditLog::log(auth()->user(), 'billing_verified', 'platform_invoice', $invoice->id,
            "Verifikasi tagihan {$invoice->period_month} milik {$invoice->owner->name}");

        return back()->with('success', 'Tagihan berhasil diverifikasi!');
    }

    public function auditLogs(Request $request)
    {
        $query = AuditLog::with('user')->latest();

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }
        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->entity_type);
        }

        $logs = $query->paginate(50)->withQueryString();

        return view('superadmin.audit-logs', compact('logs'));
    }
}

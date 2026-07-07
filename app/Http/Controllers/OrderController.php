<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\AddOn;
use App\Models\Menu;
use App\Models\Table;
use App\Services\QrisGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request, $tableCode)
    {
        // Prevent double-submit: tolak jika masih ada order pending dari session ini
        $lastOrderTime = session('last_order_time');
        if ($lastOrderTime && now()->diffInSeconds($lastOrderTime) < 5) {
            $fallback = strtoupper($tableCode) === 'TAKEAWAY' 
                ? route('menu.takeaway') 
                : route('menu.index', $tableCode);
            return redirect($fallback)->with('error', 'Pesanan sedang diproses. Tunggu beberapa detik.');
        }

        $isTakeaway = strtoupper($tableCode) === 'TAKEAWAY';
        $table = $isTakeaway ? null : Table::where('code', $tableCode)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menus,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.sugar_level' => 'nullable|in:normal,less,no_sugar',
            'items.*.temperature' => 'nullable|in:hot,cold',
            'items.*.size' => 'nullable|string|max:50',
            'items.*.addons' => 'nullable|array',
            'items.*.addons.*' => 'exists:add_ons,id',
            'items.*.item_notes' => 'nullable|string|max:200',
            'notes' => 'nullable|string',
            'payment_method' => 'required|in:qris,cash',
        ], [
            'customer_name.required' => 'Nama wajib diisi.',
            'customer_phone.required' => 'Nomor HP wajib diisi.',
            'customer_phone.regex' => 'Format nomor HP tidak valid (contoh: 08123456789).',
        ]);

        $total = 0;
        $itemData = [];
        $unavailable = [];

        foreach ($validated['items'] as $item) {
            $menu = Menu::find($item['menu_id']);
            if (!$menu) continue;
            if (!$menu->is_available) {
                $unavailable[] = $menu->name;
                continue;
            }

            $quantity = (int) $item['quantity'];
            $size = $item['size'] ?? null;

            // Get addons
            $addonIds = $item['addons'] ?? [];
            $addons = AddOn::whereIn('id', $addonIds)->where('is_available', true)->get();
            $addonPricePerUnit = $addons->sum('price');

            $sizePriceDiff = 0;
            if ($size && $menu->has_size_options && $menu->sizes) {
                foreach ($menu->sizes as $s) {
                    if ($s['name'] === $size) { $sizePriceDiff = (int) ($s['price_diff'] ?? 0); break; }
                }
            }

            $lineTotal = ($menu->price + $addonPricePerUnit + $sizePriceDiff) * $quantity;
            $total += $lineTotal;

            $itemData[] = [
                'menu' => $menu,
                'quantity' => $quantity,
                'price' => $menu->price + $sizePriceDiff,
                'sugar_level' => $item['sugar_level'] ?? null,
                'temperature' => $item['temperature'] ?? null,
                'size' => $size,
                'item_notes' => $item['item_notes'] ?? null,
                'addons' => $addons,
            ];
        }

        if (!empty($unavailable)) {
            $fallback = $isTakeaway ? route('menu.takeaway') : route('menu.index', $tableCode);
            return redirect($fallback)->with('sold_out_items', $unavailable);
        }

        if (empty($itemData)) {
            $fallback = $isTakeaway ? route('menu.takeaway') : route('menu.index', $tableCode);
            return redirect($fallback)->with('error', 'Pilih minimal 1 menu!');
        }

        $paymentMethod = $request->payment_method;

        $owner = \App\Models\User::where('role', 'owner')->where('is_active', true)->first();
        $qrisTimeout = (int) ($owner?->qris_timeout ?? 30);
        $cashTimeout  = (int) ($owner?->cash_timeout ?? 60);

        $order = DB::transaction(function () use ($table, $isTakeaway, $paymentMethod, $total, $itemData, $request, $validated, $qrisTimeout, $cashTimeout) {
            $uniqueCode = $paymentMethod === 'qris' ? Order::generateQrisUniqueCode() : 100;
            if ($paymentMethod === 'qris' && $qrisTimeout > 0) {
                $paymentExpiresAt = now()->addMinutes($qrisTimeout);
            } elseif ($paymentMethod === 'cash' && $cashTimeout > 0) {
                $paymentExpiresAt = now()->addMinutes($cashTimeout);
            } else {
                $paymentExpiresAt = null;
            }

            $order = new Order();
            $order->table_id = $isTakeaway ? null : $table->id;
            $order->is_takeaway = $isTakeaway;
            $order->order_number = $order->generateOrderNumber();
            $order->status = 'pending';
            $order->payment_method = $paymentMethod;
            $order->payment_status = 'unpaid';
            $order->total = $total;
            $order->unique_code = $uniqueCode;
            $order->payment_expires_at = $paymentExpiresAt;
            $order->notes = $request->notes;
            $order->customer_name = $validated['customer_name'];
            $order->customer_phone = $validated['customer_phone'];
            $order->save();

            foreach ($itemData as $data) {
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $data['menu']->id,
                    'item_name' => $data['menu']->name,
                    'quantity' => $data['quantity'],
                    'price' => $data['price'],
                    'sugar_level' => $data['sugar_level'],
                    'temperature' => $data['temperature'],
                    'size' => $data['size'],
                    'item_notes' => $data['item_notes'],
                ]);

                foreach ($data['addons'] as $addon) {
                    $orderItem->addons()->create([
                        'add_on_id' => $addon->id,
                        'name' => $addon->name,
                        'price' => $addon->price,
                    ]);
                }
            }

            return $order;
        });

        // mark order as verified for this session (customer just placed it)
        session(['order_verified_' . $order->id => true]);
        session(['last_order_time' => now()]);

        return redirect()->route('order.status', ['orderNumber' => $order->order_number]);
    }

    public function historyPage()
    {
        return view('order.history');
    }

    public function status($orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $order->load(['items.menu', 'items.addons', 'table']);

        if ($order->customer_phone && !session('order_verified_' . $order->id)) {
            return view('order.verify', compact('order'));
        }

        return view('order.status', compact('order'));
    }

    public function verifyPhone(Request $request, Order $order)
    {
        $phone = trim($request->input('phone', ''));

        if ($order->customer_phone && $order->customer_phone === $phone) {
            session(['order_verified_' . $order->id => true]);
            return redirect()->route('order.status', $order->order_number);
        }

        return back()->withErrors(['phone' => 'Nomor HP tidak sesuai dengan pesanan ini.'])->withInput();
    }

    public function cancel(Order $order)
    {
        if (!$order->customer_phone) {
            // Order kasir (tanpa HP) — hanya staff yang boleh cancel
            abort_unless(
                auth()->check() && in_array(auth()->user()->role, ['cashier', 'owner', 'superadmin']),
                403
            );
        } elseif (!session('order_verified_' . $order->id)) {
            return redirect()->route('order.status', $order->order_number);
        }

        if ($order->payment_status === 'unpaid') {
            $order->update(['status' => 'cancelled']);
            session()->flash('just_cancelled', true);
            return redirect($order->menu_url)->with('success', 'Pesanan dibatalkan.');
        }
        return redirect()->route('order.status', $order->order_number)->with('error', 'Pesanan sudah dibayar.');
    }

    public function confirmPayment(Order $order)
    {
        if (!$order->customer_phone) {
            // Order kasir (tanpa HP) — hanya staff yang boleh konfirmasi
            abort_unless(
                auth()->check() && in_array(auth()->user()->role, ['cashier', 'owner', 'superadmin']),
                403
            );
        } elseif (!session('order_verified_' . $order->id)) {
            return redirect()->route('order.status', $order->order_number);
        }

        if ($order->payment_status === 'unpaid') {
            $order->update(['payment_status' => 'awaiting_verification']);
            return redirect()->route('order.status', $order->order_number)->with('success', 'Konfirmasi dikirim! Menunggu verifikasi kasir.');
        }
        return redirect()->route('order.status', $order->order_number)->with('error', 'Sudah dikonfirmasi atau sudah dibayar.');
    }

    public function checkPayment(Order $order)
    {
        if ($order->payment_expires_at && now()->greaterThan($order->payment_expires_at)) {
            if ($order->payment_status !== 'paid' && $order->payment_status !== 'awaiting_verification') {
                $order->update(['status' => 'cancelled']);
                session()->flash('just_cancelled', true);
                return response()->json(['expired' => true, 'status' => 'cancelled']);
            }
            return response()->json(['expired' => true, 'payment_status' => $order->payment_status, 'status' => $order->status]);
        }

        return response()->json([
            'expired' => false,
            'payment_status' => $order->payment_status,
            'status' => $order->status,
        ]);
    }

    public function generateQr(Order $order)
    {
        $qris = new QrisGenerator();
        $amount = $order->total + $order->unique_code;

        try {
            $qrString = $qris->generate($amount);
            $merchant = $qris->getMerchantInfo();

            return response()->json([
                'qr' => $qrString,
                'merchant' => $merchant['name'] ?? '',
                'amount' => $amount,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function tableOrders($tableCode)
    {
        $isTakeaway = strtoupper($tableCode) === 'TAKEAWAY';

        if ($isTakeaway) {
            $query = Order::where('is_takeaway', true);
        } else {
            $table = Table::where('code', $tableCode)->where('is_active', true)->firstOrFail();
            $query = Order::where('table_id', $table->id);
        }

        $activeOrders = (clone $query)
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->count();

        $latestOrder = (clone $query)
            ->latest()
            ->first();

        return response()->json([
            'active_count' => $activeOrders,
            'latest_status' => $latestOrder ? $latestOrder->status : null,
            'latest_payment' => $latestOrder ? $latestOrder->payment_status : null,
            'latest_id' => $latestOrder ? $latestOrder->id : null,
            'latest_number' => $latestOrder ? $latestOrder->order_number : null,
        ]);
    }

    public function ordersByPhone(Request $request)
    {
        $phone = trim($request->input('phone', ''));
        if (!$phone || !preg_match('/^(\+62|62|0)8[0-9]{7,12}$/', $phone)) {
            return response()->json([]);
        }

        $orders = Order::where('customer_phone', $phone)
            ->whereDate('created_at', '>=', now()->subDays(7))
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get(['id', 'order_number', 'status', 'payment_status', 'total', 'unique_code', 'created_at']);

        return response()->json($orders->map(fn($o) => [
            'id' => $o->id,
            'number' => $o->order_number,
            'status' => $o->status,
            'payment' => $o->payment_status,
            'total' => (int) $o->total + (int) $o->unique_code,
            'date' => $o->created_at->format('d M, H:i'),
        ]));
    }

    public function receipt(Order $order)
    {
        if ($order->status !== 'completed') abort(404);

        // Sama seperti status(): order ber-nomor HP harus diverifikasi dulu agar
        // struk tidak bisa diakses lewat tebak ID berurutan.
        if ($order->customer_phone && !session('order_verified_' . $order->id)) {
            return redirect()->route('order.status', $order->order_number);
        }

        $order->load(['items.menu', 'items.addons', 'table', 'user']);
        return view('order.receipt', compact('order'));
    }

    public function thermalReceipt(Order $order)
    {
        if ($order->status !== 'completed') abort(404);

        if ($order->customer_phone && !session('order_verified_' . $order->id)) {
            return redirect()->route('order.status', $order->order_number);
        }

        $order->load(['items.menu', 'items.addons', 'table', 'user']);
        return view('order.thermal-receipt', compact('order'));
    }

    public function batchStatus(Request $request)
    {
        $raw = $request->input('ids', []);
        if (is_string($raw)) {
            $ids = array_map('intval', explode(',', $raw));
        } elseif (is_array($raw)) {
            $ids = array_map('intval', $raw);
        } else {
            return response()->json([]);
        }
        $ids = array_filter($ids, fn($id) => $id > 0);
        if (empty($ids)) {
            return response()->json([]);
        }

        $orders = Order::whereIn('id', $ids)->get(['id', 'status', 'payment_status']);

        return response()->json($orders->map(function ($o) {
            return [
                'id' => $o->id,
                'status' => $o->status,
                'payment' => $o->payment_status,
            ];
        }));
    }
}

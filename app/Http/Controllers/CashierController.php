<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Table;
use App\Models\Menu;
use App\Models\AddOn;
use App\Models\MenuCategory;
use App\Models\OrderItem;
use App\Models\AuditLog;
use App\Services\ImageProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CashierController extends Controller
{
    // ============ DASHBOARD (legacy) ============

    private function getActiveOrders()
    {
        return Order::with(['items.menu', 'items.addons', 'table'])
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->where(function ($q) {
                $q->where('payment_method', 'cash');
                $q->orWhere(function ($q2) {
                    $q2->where('payment_method', 'qris')
                       ->whereIn('payment_status', ['awaiting_verification', 'paid']);
                });
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    private function getDashboardStats(): array
    {
        // Filter sama dengan getActiveOrders(): hanya tampilkan order yang relevan untuk kasir
        $baseQuery = Order::whereNotIn('status', ['completed', 'cancelled'])
            ->where(function ($q) {
                $q->where('payment_method', 'cash');
                $q->orWhere(function ($q2) {
                    $q2->where('payment_method', 'qris')
                       ->whereIn('payment_status', ['awaiting_verification', 'paid']);
                });
            });

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, payment_status, COUNT(*) as count')
            ->groupBy('status', 'payment_status')
            ->get();

        $pending = $statusCounts->where('status', 'pending')->sum('count');
        $preparing = $statusCounts->where('status', 'preparing')->sum('count');
        $ready = $statusCounts->where('status', 'ready')->sum('count');
        $awaitingVerification = $statusCounts->where('payment_status', 'awaiting_verification')->sum('count');

        $todayStats = Order::whereDate('created_at', today())
            ->selectRaw('COUNT(*) as orders, SUM(total) as total, SUM(unique_code) as fee')
            ->first();

        return [
            'pending' => $pending,
            'awaiting_verification' => $awaitingVerification,
            'preparing' => $preparing,
            'ready' => $ready,
            'today_total' => $todayStats->total ?? 0,
            'today_orders' => $todayStats->orders ?? 0,
            'today_fee' => $todayStats->fee ?? 0,
        ];
    }

    public function dashboard()
    {
        $orders = $this->getActiveOrders();
        $openTables = Table::where('is_active', true)->get();
        $stats = $this->getDashboardStats();

        return view('cashier.dashboard', compact('orders', 'openTables', 'stats'));
    }

    public function dashboardData()
    {
        $orders = $this->getActiveOrders();
        $openTables = Table::where('is_active', true)->count();
        $stats = $this->getDashboardStats();

        $ordersData = $orders->map(fn($order) => [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'table' => $order->table_code,
            'customer_name' => $order->customer_name,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method,
            'total' => (int) $order->total,
            'unique_code' => (int) $order->unique_code,
            'items' => $order->items->map(function ($item) {
                // Selisih harga ukuran (untuk ditampilkan eksplisit, mis. "Large +5.000")
                $sizeDiff = 0;
                if ($item->size && $item->menu && $item->menu->sizes) {
                    foreach ($item->menu->sizes as $s) {
                        if (($s['name'] ?? null) === $item->size) {
                            $sizeDiff = (int) ($s['price_diff'] ?? 0);
                            break;
                        }
                    }
                }
                return [
                    'id' => $item->id,
                    'name' => $item->item_name ?? $item->menu?->name ?? '-',
                    'quantity' => $item->quantity,
                    'price' => (int) $item->price,      // per unit (sudah termasuk selisih ukuran)
                    'size_diff' => $sizeDiff,           // selisih harga ukuran per unit
                    'subtotal' => $item->subtotal,
                    'is_done' => $item->is_done,
                    'is_served' => $item->is_served,
                    'size' => $item->size,
                    'sugar_level' => $item->sugar_level,
                    'temperature' => $item->temperature,
                    'item_notes' => $item->item_notes,
                    'addons' => $item->addons->map(fn($a) => ['name' => $a->name, 'price' => (int) $a->price])->values()->toArray(),
                ];
            }),
        ]);

        return response()->json([
            'orders' => $ordersData,
            'openTables' => $openTables,
            'stats' => $stats,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    // ============ ORDER ACTIONS ============

    public function updateStatus(Order $order, Request $request)
    {
        $request->validate(['status' => 'required|in:pending,preparing,ready,completed']);

        $newStatus = $request->status;

        if ($newStatus === 'completed' && $order->payment_status !== 'paid') {
            return redirect()->route('cashier.dashboard')->with('error', 'Pesanan belum dibayar, tidak bisa diselesaikan.');
        }

        $oldStatus = $order->status;
        $order->update(['status' => $newStatus]);

        // Sinkronkan item dengan status agar dapur tidak menampilkan tombol selesai lagi
        if ($newStatus === 'ready') {
            $order->items()->update(['is_done' => true]);
        } elseif ($newStatus === 'completed') {
            $order->items()->update(['is_done' => true, 'is_served' => true]);
        } elseif ($newStatus === 'pending') {
            $order->items()->update(['is_done' => false, 'is_served' => false]);
        }

        AuditLog::log(auth()->user(), 'updated', 'order', $order->id,
            "Status {$order->order_number}: {$oldStatus} → {$newStatus}",
            ['status' => $oldStatus],
            ['status' => $newStatus]);

        return redirect()->route('cashier.dashboard')->with('success', 'Status updated!');
    }

    public function verifyPayment(Order $order)
    {
        if ($order->payment_status === 'awaiting_verification') {
            $order->update(['payment_status' => 'paid', 'user_id' => auth()->id()]);

            AuditLog::log(auth()->user(), 'verified', 'order', $order->id,
                "Pembayaran {$order->order_number} diverifikasi",
                ['payment_status' => 'awaiting_verification'],
                ['payment_status' => 'paid']);

            return redirect()->route('cashier.dashboard')->with('success', 'Pembayaran terverifikasi untuk ' . $order->order_number);
        }
        return redirect()->route('cashier.dashboard')->with('error', 'Tidak bisa diverifikasi (status: ' . $order->payment_status . ').');
    }

    public function cancelOrder(Order $order)
    {
        if (in_array($order->payment_status, ['unpaid', 'awaiting_verification'])) {
            $order->update(['status' => 'cancelled']);

            AuditLog::log(auth()->user(), 'cancelled', 'order', $order->id,
                "Order {$order->order_number} dibatalkan");

            return redirect()->route('cashier.dashboard')->with('success', 'Pesanan ' . $order->order_number . ' dibatalkan.');
        }
        return redirect()->route('cashier.dashboard')->with('error', 'Pesanan sudah dibayar, tidak bisa dibatalkan.');
    }

    public function closeOrder(Order $order)
    {
        if ($order->status === 'completed') {
            return back()->with('error', 'Pesanan sudah selesai.');
        }

        if ($order->payment_status !== 'paid') {
            return back()->with('error', 'Pesanan belum dibayar, tidak bisa ditutup.');
        }

        $order->update(['status' => 'completed']);
        AuditLog::log(auth()->user(), 'closed', 'order', $order->id,
            "Order {$order->order_number} ditutup kasir",
            ['status' => $order->getOriginal('status')],
            ['status' => 'completed']);

        return redirect()->route('cashier.dashboard')->with('success', "Order {$order->order_number} selesai!");
    }

    // ============ MENU CRUD ============

    public function menu()
    {
        $user = auth()->user();
        $ownerId = $user->role === 'owner' ? $user->id : $user->owner_id;
        $menus = Menu::with('menuCategory')->orderBy('category')->orderBy('name')->get();
        $allAddons = AddOn::where('is_available', true)->get();
        $categories = MenuCategory::where('owner_id', $ownerId)->orderBy('sort_order')->orderBy('name')->get();
        return view('cashier.menu', compact('menus', 'allAddons', 'categories'));
    }

    public function menuStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:500',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data = $request->only('name', 'price', 'cost', 'description');
        $data['cost'] = (float) ($data['cost'] ?? 0);

        $data['category'] = in_array($request->jenis, ['drinks', 'food']) ? $request->jenis : 'drinks';
        $data['menu_category_id'] = ($request->filled('menu_category_id') && is_numeric($request->menu_category_id))
            ? (int) $request->menu_category_id
            : null;
        // Sugar/temperature/size options are drink-only; never apply them to food.
        $isDrink = $data['category'] === 'drinks';
        $data['has_sugar_options'] = $isDrink && $request->boolean('has_sugar_options');
        $data['has_temperature_options'] = $isDrink && $request->boolean('has_temperature_options');
        $data['has_size_options'] = $isDrink && $request->boolean('has_size_options');
        $data['flavors'] = $request->input('flavors') ? array_values(array_filter(array_map('trim', explode(',', $request->input('flavors'))))) : null;
        $sizeNames = $request->input('size_name', []);
        $sizePrices = $request->input('size_price', []);
        $sizes = [];
        foreach ($sizeNames as $i => $name) {
            if (!empty(trim($name))) {
                $sizes[] = ['name' => trim($name), 'price_diff' => (int) ($sizePrices[$i] ?? 0)];
            }
        }
        $data['sizes'] = !empty($sizes) ? $sizes : null;

        if ($request->hasFile('image')) {
            $data['image'] = ImageProcessor::store($request->file('image'), 'menu', 1024, 75);
        }

        $menu = Menu::create($data);

        // Save inline add-ons
        $addonNames = $request->input('addon_name', []);
        $addonPrices = $request->input('addon_price', []);
        foreach ($addonNames as $i => $name) {
            if (!empty(trim($name)) && isset($addonPrices[$i]) && $addonPrices[$i] >= 0) {
                $addon = AddOn::firstOrCreate(['name' => trim($name)], ['price' => (int) $addonPrices[$i], 'is_available' => true]);
                $menu->addons()->syncWithoutDetaching([$addon->id]);
            }
        }

        AuditLog::log(auth()->user(), 'created', 'menu', $menu->id, "Menu baru: {$request->name}");
        return redirect()->route('cashier.menu')->with('success', 'Menu added!');
    }

    public function menuUpdate(Menu $menu, Request $request)
    {
        $data = $request->only('name', 'price', 'cost', 'description', 'is_available');
        if (array_key_exists('cost', $data)) {
            $data['cost'] = (float) ($data['cost'] ?? 0);
        }

        if ($request->has('jenis')) {
            $data['category'] = in_array($request->jenis, ['drinks', 'food']) ? $request->jenis : $menu->category;
        }
        $data['menu_category_id'] = $request->has('menu_category_id')
            ? ($request->filled('menu_category_id') && is_numeric($request->menu_category_id) ? (int) $request->menu_category_id : null)
            : $menu->menu_category_id;
        // Sugar/temperature/size options are drink-only; never apply them to food.
        $isDrink = ($data['category'] ?? $menu->category) === 'drinks';
        $data['has_sugar_options'] = $isDrink && $request->boolean('has_sugar_options');
        $data['has_temperature_options'] = $isDrink && $request->boolean('has_temperature_options');
        $data['has_size_options'] = $isDrink && $request->boolean('has_size_options');
        $data['flavors'] = $request->input('flavors') ? array_values(array_filter(array_map('trim', explode(',', $request->input('flavors'))))) : null;
        $sizeNames = $request->input('size_name', []);
        $sizePrices = $request->input('size_price', []);
        $sizes = [];
        foreach ($sizeNames as $i => $name) {
            if (!empty(trim($name))) {
                $sizes[] = ['name' => trim($name), 'price_diff' => (int) ($sizePrices[$i] ?? 0)];
            }
        }
        $data['sizes'] = !empty($sizes) ? $sizes : null;

        if ($request->hasFile('image')) {
            if ($menu->image) {
                Storage::disk('public')->delete($menu->image);
            }
            $data['image'] = ImageProcessor::store($request->file('image'), 'menu', 1024, 75);
        } elseif ($request->boolean('remove_image')) {
            if ($menu->image) {
                Storage::disk('public')->delete($menu->image);
            }
            $data['image'] = null;
        }

        $menu->update($data);
        AuditLog::log(auth()->user(), 'updated', 'menu', $menu->id, "Menu {$menu->name} diupdate");
        return redirect()->route('cashier.menu')->with('success', 'Menu updated!');
    }

    public function menuDelete(Menu $menu)
    {
        if ($menu->image) {
            Storage::disk('public')->delete($menu->image);
        }
        AuditLog::log(auth()->user(), 'deleted', 'menu', $menu->id, "Menu {$menu->name} dihapus");
        $menu->delete();
        return redirect()->route('cashier.menu')->with('success', 'Menu deleted!');
    }

    // ============ MENU CATEGORY CRUD ============

    public function categoryStore(Request $request)
    {
        $request->validate(['name' => 'required|string|max:100']);

        $user = auth()->user();
        $ownerId = $user->role === 'owner' ? $user->id : $user->owner_id;

        $max = MenuCategory::where('owner_id', $ownerId)->max('sort_order') ?? -1;
        MenuCategory::create([
            'owner_id'   => $ownerId,
            'name'       => $request->name,
            'sort_order' => $max + 1,
        ]);

        return redirect()->route('cashier.menu')->with('success', 'Kategori ditambahkan.');
    }

    public function categoryUpdate(MenuCategory $menuCategory, Request $request)
    {
        $request->validate(['name' => 'required|string|max:100']);
        $menuCategory->update(['name' => $request->name]);
        return redirect()->route('cashier.menu')->with('success', 'Kategori diperbarui.');
    }

    public function categoryDelete(MenuCategory $menuCategory)
    {
        // Detach menus from this category (they fall back to type-based grouping)
        Menu::where('menu_category_id', $menuCategory->id)->update(['menu_category_id' => null]);
        $menuCategory->delete();
        return redirect()->route('cashier.menu')->with('success', 'Kategori dihapus.');
    }

    // ============ ADD-ON CRUD ============

    public function addonStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'category' => 'nullable|in:drinks,food',
            'menu_id' => 'nullable|exists:menus,id',
        ]);

        AddOn::create([
            'name' => $request->name,
            'price' => $request->price,
            'category' => $request->category ?? 'drinks',
            'menu_id' => $request->menu_id,
        ]);

        return redirect()->route('cashier.menu')->with('success', 'Add-on added!');
    }

    public function addonUpdate(AddOn $addon, Request $request)
    {
        $addon->update($request->only('name', 'price', 'is_available', 'category'));
        return redirect()->route('cashier.menu')->with('success', 'Add-on updated!');
    }

    public function addonDelete(AddOn $addon)
    {
        $addon->delete();
        return redirect()->route('cashier.menu')->with('success', 'Add-on deleted!');
    }

    // ============ TABLE CRUD + OPEN/CLOSE ============

    public function tables()
    {
        $tables = Table::orderBy('code')->get();
        $openBills = Order::where('payment_status', 'unpaid')
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->with('items.menu')
            ->get()
            ->keyBy('table_id');

        return view('cashier.tables', compact('tables', 'openBills'));
    }

    public function tablesManage()
    {
        $tables = Table::where('code', '!=', 'TAKEAWAY')->orderBy('code')->get();
        return view('cashier.tables-manage', compact('tables'));
    }

    public function tableStore(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:20',
            'name' => 'nullable|string|max:100',
        ]);

        $existing = Table::withTrashed()->where('code', $request->code)->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
                $existing->update(['name' => $request->name ?: $existing->name, 'is_active' => true]);
            } else {
                return back()->withErrors(['code' => 'Kode meja sudah digunakan.'])->withInput();
            }
        } else {
            Table::create(['code' => $request->code, 'name' => $request->name, 'is_active' => true]);
        }

        return redirect()->route('cashier.tables.manage')->with('success', 'Meja berhasil ditambahkan.');
    }

    public function tableDelete(Table $table)
    {
        if ($table->code === 'TAKEAWAY') {
            return redirect()->route('cashier.tables.manage')->with('error', 'Meja TAKEAWAY tidak bisa dihapus.');
        }
        $table->delete();
        return redirect()->route('cashier.tables.manage')->with('success', 'Meja berhasil dihapus.');
    }

    public function tableUpdate(Request $request, Table $table)
    {
        if ($table->code === 'TAKEAWAY') {
            return redirect()->route('cashier.tables.manage')->with('error', 'Meja TAKEAWAY tidak bisa diedit.');
        }
        $request->validate([
            'code' => ['required', 'string', 'max:20', \Illuminate\Validation\Rule::unique('tables', 'code')->ignore($table->id)->whereNull('deleted_at')],
            'name' => 'nullable|string|max:100',
        ]);

        $table->update($request->only('code', 'name'));
        return redirect()->route('cashier.tables.manage')->with('success', "Meja {$table->code} diupdate!");
    }

    public function openTable(Table $table)
    {
        $table->update(['is_active' => true]);
        AuditLog::log(auth()->user(), 'open_table', 'table', $table->id, "Meja {$table->code} dibuka");
        return back()->with('success', "Meja {$table->code} dibuka.");
    }

    public function closeTable(Table $table)
    {
        $activeOrders = Order::where('table_id', $table->id)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->count();

        if ($activeOrders > 0) {
            return back()->with('error', "Masih ada {$activeOrders} pesanan aktif di meja {$table->code}. Selesaikan dulu.");
        }

        $table->update(['is_active' => false]);
        AuditLog::log(auth()->user(), 'close_table', 'table', $table->id, "Meja {$table->code} ditutup");
        return back()->with('success', "Meja {$table->code} ditutup.");
    }

    // ============ QR CODE ============

    public function qrCode($tableCode)
    {
        $table = Table::where('code', $tableCode)->firstOrFail();
        $url   = route('menu.index', ['tableCode' => $table->code]);

        // Resolve owner: authenticated owner/cashier, or fallback to first active owner
        $user  = auth()->user();
        $owner = match($user?->role) {
            'owner'              => $user,
            'cashier', 'kitchen' => $user->owner,
            default              => \App\Models\User::where('role', 'owner')->where('is_active', true)->first(),
        };

        $accentColor = $owner?->theme_color ?? '#b45309';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) $accentColor = '#b45309';
        // Allow ?theme= and ?size= for live preview from settings page
        $qrTheme = request()->query('theme', $owner?->qr_theme ?? 'classic');
        $qrSize  = request()->query('size',  $owner?->qr_size  ?? 'standard');
        if (!in_array($qrTheme, ['classic','minimal','color']))              $qrTheme = 'classic';
        if (!in_array($qrSize,  ['compact','standard','tall','banner']))     $qrSize  = 'standard';
        $cafeName    = $owner?->restaurant_name ?? 'Cafe';
        $cafeLogoUrl = ($owner?->cafe_logo) ? \Illuminate\Support\Facades\Storage::url($owner->cafe_logo) : null;

        return view('cashier.qrcode', compact('table', 'url', 'accentColor', 'qrTheme', 'qrSize', 'cafeName', 'cafeLogoUrl'));
    }

    public function qrCodeAll()
    {
        $tables = Table::where('code', '!=', 'TAKEAWAY')->orderBy('code')->get();

        $user  = auth()->user();
        $owner = match($user?->role) {
            'owner'              => $user,
            'cashier', 'kitchen' => $user->owner,
            default              => \App\Models\User::where('role', 'owner')->where('is_active', true)->first(),
        };

        $accentColor = $owner?->theme_color ?? '#b45309';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) $accentColor = '#b45309';
        $qrTheme = $owner?->qr_theme ?? 'classic';
        if (!in_array($qrTheme, ['classic','minimal','color'])) $qrTheme = 'classic';
        $qrSize  = $owner?->qr_size ?? 'standard';
        if (!in_array($qrSize, ['compact','standard','tall','banner'])) $qrSize = 'standard';
        $cafeName    = $owner?->restaurant_name ?? 'Cafe';
        $cafeLogoUrl = ($owner?->cafe_logo) ? \Illuminate\Support\Facades\Storage::url($owner->cafe_logo) : null;

        $urls = $tables->mapWithKeys(fn($t) => [$t->code => route('menu.index', ['tableCode' => $t->code])]);

        return view('cashier.qrcode-all', compact('tables', 'urls', 'accentColor', 'qrTheme', 'qrSize', 'cafeName', 'cafeLogoUrl'));
    }

    // ============ HISTORY ============

    public function history(Request $request)
    {
        if ($request->has('_filter')) {
            session(['history_hide_cancelled' => $request->boolean('hide_cancelled')]);
        }
        $hideCancelled = session('history_hide_cancelled', false);

        $statuses = $hideCancelled
            ? ['preparing', 'ready', 'completed']
            : ['preparing', 'ready', 'completed', 'cancelled'];

        $query = Order::with(['items.menu', 'items.addons', 'table'])
            ->whereIn('status', $statuses)
            ->orderBy('created_at', 'desc');

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $orders = $query->paginate(20)->withQueryString();

        $paidOrders = Order::whereIn('status', ['preparing', 'ready', 'completed']);
        $completedOrders = Order::where('status', 'completed');
        $cancelledOrders = Order::where('status', 'cancelled');

        if ($request->filled('date_from')) {
            $paidOrders->whereDate('created_at', '>=', $request->date_from);
            $completedOrders->whereDate('created_at', '>=', $request->date_from);
            $cancelledOrders->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $paidOrders->whereDate('created_at', '<=', $request->date_to);
            $completedOrders->whereDate('created_at', '<=', $request->date_to);
            $cancelledOrders->whereDate('created_at', '<=', $request->date_to);
        }

        $stats = [
            'total_orders' => $paidOrders->count() + $cancelledOrders->count(),
            'completed' => $completedOrders->count(),
            'cancelled' => $cancelledOrders->count(),
            'gross_income' => $paidOrders->sum(DB::raw('total + unique_code')),
            'platform_fee' => $paidOrders->sum('unique_code'),
            'net_income' => $paidOrders->sum('total'),
        ];

        return view('cashier.history', compact('orders', 'stats', 'hideCancelled'));
    }

    // ============ WALK-IN ORDER ============

    public function orderForm(Table $table)
    {
        $menus = Menu::where('is_available', true)->with(['addons', 'menuCategory'])->get()
            ->sortBy(fn($m) => [$m->menuCategory ? $m->menuCategory->sort_order : ($m->category === 'drinks' ? 0 : 99), $m->name])
            ->groupBy(fn($m) => $m->menuCategory ? $m->menuCategory->name : ($m->category === 'drinks' ? 'Minuman' : 'Makanan'));
        $tables = Table::orderBy('code')->get();
        $isTakeaway = $table->code === 'TAKEAWAY';
        $existingBill = null;

        if (!$isTakeaway) {
            $existingBill = Order::where('table_id', $table->id)
                ->where('payment_status', 'unpaid')
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->with('items.menu', 'items.addons')
                ->first();
        }

        return view('cashier.order-form', compact('table', 'menus', 'existingBill', 'isTakeaway', 'tables'));
    }

    public function orderStore(Request $request, Table $table)
    {
        $isTakeaway = $table->code === 'TAKEAWAY';

        $rules = [
            'customer_name' => 'required|string|max:255',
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
        ];

        if ($isTakeaway) {
            $rules['payment_method'] = 'required|in:qris,cash';
        } else {
            $rules['payment_method'] = 'nullable|in:qris,cash';
        }

        $validated = $request->validate($rules);

        $total = 0;
        $itemData = [];

        foreach ($validated['items'] as $item) {
            $menu = Menu::find($item['menu_id']);
            if (!$menu) continue;

            $quantity = (int) $item['quantity'];
            $size = $item['size'] ?? null;
            $addonIds = $item['addons'] ?? [];
            $addons = AddOn::whereIn('id', $addonIds)->where('is_available', true)->get();
            $addonPricePerUnit = $addons->sum('price');

            // Size price diff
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

        if (empty($itemData)) {
            return back()->with('error', 'Pilih minimal 1 menu!');
        }

        $isExistingBill = false;
        $order = DB::transaction(function () use ($validated, $table, $isTakeaway, $total, $itemData, &$isExistingBill) {
            if (!$isTakeaway) {
                $existingOrder = Order::where('table_id', $table->id)
                    ->where('payment_status', 'unpaid')
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->lockForUpdate()
                    ->first();

                if ($existingOrder) {
                    $order = $existingOrder;
                    $order->total = $order->total + $total;
                    $order->notes = ($validated['notes'] ?? null) ?: $order->notes;
                    $order->save();

                    foreach ($itemData as $data) {
                        $orderItem = $order->items()->create([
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

                    $isExistingBill = true;
                    return $order;
                }
            }

            $order = new Order();
            $order->table_id = $table->id;
            $order->user_id = auth()->id();
            $order->order_number = $order->generateOrderNumber($isTakeaway ? 'ORD' : 'BILL');
            $order->status = $isTakeaway ? 'pending' : 'preparing';
            $order->payment_method = $isTakeaway ? $validated['payment_method'] : 'cash';
            $order->payment_status = 'unpaid';
            $order->total = $total;
            $order->unique_code = 0;
            $order->notes = $validated['notes'] ?? null;
            $order->customer_name = $validated['customer_name'] ?? null;
            $order->save();

            foreach ($itemData as $data) {
                $orderItem = $order->items()->create([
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

        if ($isExistingBill) {
            AuditLog::log(auth()->user(), 'updated', 'order', $order->id, "Tambah item ke bill {$order->order_number}");
            return redirect()->route('cashier.open-bill')->with('success', "Item ditambahkan ke bill {$order->order_number}!");
        }

        AuditLog::log(auth()->user(), 'created', 'order', $order->id, "Order {$order->order_number} via kasir untuk meja {$table->code}");

        // Takeaway: process payment immediately
        if ($isTakeaway) {
            $method = $validated['payment_method'];
            $order->payment_method = $method;
            if ($method === 'qris') {
                $order->unique_code = Order::generateQrisUniqueCode();
                $order->save();
                return redirect()->route('order.status', ['orderNumber' => $order->order_number]);
            }
            $order->payment_status = 'paid';
            $order->unique_code = 100;
            $order->save();
            AuditLog::log(auth()->user(), 'paid', 'order', $order->id, "Order {$order->order_number} dibayar tunai");
            return redirect()->route('cashier.order.receipt', $order);
        }

        return redirect()->route('cashier.open-bill')->with('success', "Bill {$order->order_number} dibuat!");
    }

    public function billPay(Request $request, Order $order)
    {
        if ($order->payment_status !== 'unpaid') {
            return back()->with('error', 'Bill sudah dibayar.');
        }

        $method = $request->input('payment_method', 'cash');
        $order->payment_method = $method;

        if ($method === 'qris') {
            $order->unique_code = Order::generateQrisUniqueCode();
            $order->update();
            return redirect()->route('order.status', ['orderNumber' => $order->order_number]);
        }

        $order->payment_status = 'paid';
        $order->unique_code = 100;
        // Order meja/takeaway yang belum disiapkan (pending) tetap masuk antrian
        // "Siapkan" setelah bayar. Open bill (sudah jalan: preparing/ready) langsung
        // selesai saat ditutup karena pesanan sudah disajikan.
        if ($order->status !== 'pending') {
            $order->status = 'completed';
        }
        $order->save();

        AuditLog::log(auth()->user(), 'paid', 'order', $order->id, "Bill {$order->order_number} dibayar tunai");

        return redirect()->route('cashier.order.receipt', $order);
    }

    // ============ SIMPLE ORDER (no table) ============

    public function orderSimple()
    {
        $menus = Menu::where('is_available', true)->with(['addons', 'menuCategory'])->get()
            ->sortBy(fn($m) => [$m->menuCategory ? $m->menuCategory->sort_order : ($m->category === 'drinks' ? 0 : 99), $m->name])
            ->groupBy(fn($m) => $m->menuCategory ? $m->menuCategory->name : ($m->category === 'drinks' ? 'Minuman' : 'Makanan'));
        return view('cashier.order-simple', compact('menus'));
    }

    public function orderStoreSimple(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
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
        ]);

        $total = 0;
        $itemData = [];
        foreach ($validated['items'] as $item) {
            $menu = Menu::find($item['menu_id']);
            if (!$menu) continue;
            $qty = (int) $item['quantity'];
            $size = $item['size'] ?? null;
            $addonIds = $item['addons'] ?? [];
            $addons = AddOn::whereIn('id', $addonIds)->where('is_available', true)->get();
            $addonPrice = $addons->sum('price');
            $sizePriceDiff = 0;
            if ($size && $menu->has_size_options && $menu->sizes) {
                foreach ($menu->sizes as $s) {
                    if ($s['name'] === $size) { $sizePriceDiff = (int) ($s['price_diff'] ?? 0); break; }
                }
            }
            $total += ($menu->price + $addonPrice + $sizePriceDiff) * $qty;
            $itemData[] = ['menu' => $menu, 'quantity' => $qty, 'price' => $menu->price + $sizePriceDiff, 'sugar_level' => $item['sugar_level'] ?? null, 'temperature' => $item['temperature'] ?? null, 'size' => $size, 'item_notes' => $item['item_notes'] ?? null, 'addons' => $addons];
        }
        if (empty($itemData)) return back()->with('error', 'Pilih minimal 1 menu!');

        $order = DB::transaction(function () use ($validated, $total, $itemData) {
            $order = new Order();
            $order->table_id = null;
            $order->user_id = auth()->id();
            $order->is_takeaway = true;
            $order->order_number = $order->generateOrderNumber('ORD');
            $order->status = 'pending';
            $order->payment_method = $validated['payment_method'];
            $order->payment_status = 'unpaid';
            $order->total = $total;
            $order->unique_code = 0;
            $order->notes = $validated['notes'] ?? null;
            $order->customer_name = $validated['customer_name'];
            $order->save();

            foreach ($itemData as $data) {
                $oi = $order->items()->create(['menu_id' => $data['menu']->id, 'item_name' => $data['menu']->name, 'quantity' => $data['quantity'], 'price' => $data['price'], 'sugar_level' => $data['sugar_level'], 'temperature' => $data['temperature'], 'size' => $data['size'], 'item_notes' => $data['item_notes']]);
                foreach ($data['addons'] as $a) $oi->addons()->create(['add_on_id' => $a->id, 'name' => $a->name, 'price' => $a->price]);
            }

            return $order;
        });

        $method = $validated['payment_method'];
        $order->payment_method = $method;
        if ($method === 'qris') {
            $order->unique_code = Order::generateQrisUniqueCode();
            $order->save();
            return redirect()->route('order.status', ['orderNumber' => $order->order_number]);
        }
        $order->payment_status = 'paid';
        $order->unique_code = 100;
        $order->save();
        AuditLog::log(auth()->user(), 'paid', 'order', $order->id, "Order {$order->order_number} dibayar tunai");
        return redirect()->route('cashier.order.receipt', $order);
    }

    public function deleteItem($id)
    {
        $orderItem = OrderItem::findOrFail($id);
        $order = $orderItem->order;

        if ($order->payment_status !== 'unpaid') {
            return back()->with('error', 'Hanya bill yang belum dibayar yang bisa diedit.');
        }

        DB::transaction(function () use ($order, $orderItem) {
            $order->total = $order->total - $orderItem->subtotal;
            $orderItem->delete();

            $remaining = $order->items()->count();
            if ($remaining === 0) {
                $order->update(['status' => 'cancelled', 'total' => 0]);
            } else {
                $order->save();
            }
        });

        $order->refresh();
        if ($order->status === 'cancelled') {
            return back()->with('success', 'Bill dibatalkan karena semua item dihapus.');
        }

        return back()->with('success', 'Item dihapus dari bill.');
    }

    public function receipt(Order $order, Request $request)
    {
        $order->load(['items.menu', 'items.addons', 'table']);
        // ?bare=1 -> fragmen ringan tanpa admin layout (dipakai fetch print
        // dari dashboard/history supaya cepat, tidak merender sidebar & aset).
        $view = $request->boolean('bare') ? 'cashier.receipt-bare' : 'cashier.receipt';
        return view($view, compact('order'));
    }
}

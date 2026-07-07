# Kitchen Station System — Implementation Plan

## Overview

Add a station concept (Bar / Kitchen) to the existing Laravel cafe POS. Stations map to `menu_categories.type`: drinks → bar, food → kitchen. Kitchen staff get assigned a station; they only see items matching their station on the KDS. Staff with station "all" act as helpers and see everything.

---

## Phase 1: Database Migration

### Migration: `add_station_to_users_table`

```php
Schema::table('users', function (Blueprint $table) {
    $table->enum('station', ['bar', 'kitchen', 'all'])
          ->nullable()
          ->default(null)
          ->after('role');
});
```

- Only meaningful for `role = kitchen`. Other roles stay `null`.
- `null` treated as "all" for backward compat with existing kitchen users.

No other table changes needed. Station mapping is derived live from `menu_categories.type`.

---

## Phase 2: Model Layer

### 2a. `app/Models/User.php` — Add station helpers

```php
public function canHandleStation(string $target): bool
{
    if ($this->role !== 'kitchen') return true;
    return in_array($this->station, ['all', null], true) || $this->station === $target;
}
```

### 2b. `app/Models/OrderItem.php` — Add station accessor + scope

```php
public function getStationAttribute(): string
{
    return match ($this->menu?->category?->type) {
        'drinks' => 'bar',
        default  => 'kitchen', // food, null, unknown
    };
}

public function scopeForStation(Builder $query, ?string $station): Builder
{
    if (!$station || $station === 'all') return $query;

    return $query->whereHas('menu.category', function ($q) use ($station) {
        match ($station) {
            'bar'     => $q->where('type', 'drinks'),
            'kitchen' => $q->whereIn('type', ['food'])->orWhereNull('type'),
        };
    });
}
```

### 2c. `app/Models/Order.php` — Add completion helpers

```php
public function isFullyDone(): bool
{
    return $this->items()->where('is_done', false)->doesntExist();
}
```

---

## Phase 3: Controller — `KitchenController`

### 3a. Resolve current user's station

Add a private helper:

```php
private function resolveStation(): ?string
{
    $user = auth()->user();
    if ($user->role === 'owner' || $user->role === 'superadmin') return null; // see all
    return $user->station ?? 'all';
}
```

### 3b. Rework `getKitchenOrders()`

The new version filters the **item** eager-load rather than the order itself, so an order appears for bar staff only with its drink items, and for kitchen staff only with its food items.

```php
private function getKitchenOrders(?string $station): Collection
{
    return Order::with(['items' => function ($q) use ($station) {
            $q->with(['menu.category', 'addons']);
            if ($station && $station !== 'all') {
                $q->forStation($station);
            }
        }, 'table'])
        ->whereIn('status', ['preparing', 'ready'])
        ->whereHas('items', function ($q) use ($station) {
            if ($station && $station !== 'all') {
                $q->forStation($station);
            }
        })
        ->orderBy('created_at')
        ->get();
}
```

### 3c. Rework `getKitchenStats()`

Count items (not orders) per station for accurate dashboard numbers:

```php
private function getKitchenStats(?string $station): array
{
    $base = OrderItem::whereHas('order', fn($q) => $q->whereIn('status', ['preparing', 'ready']));
    if ($station && $station !== 'all') {
        $base->forStation($station);
    }

    $pending  = (clone $base)->where('is_done', false)->count();
    $done     = (clone $base)->where('is_done', true)->count();
    $readyOrders = Order::where('status', 'ready')
        ->when($station && $station !== 'all', fn($q) => $q->whereHas('items.menu.category', ...))
        ->count();

    return compact('pending', 'done', 'readyOrders');
}
```

### 3d. Rework `index()` and `indexData()`

Both call `resolveStation()` and pass it through:

```php
public function index()
{
    $station = $this->resolveStation();
    $orders  = $this->getKitchenOrders($station);
    $stats   = $this->getKitchenStats($station);
    return view('kitchen.index', compact('orders', 'stats', 'station'));
}

public function indexData()
{
    $station = $this->resolveStation();
    $orders  = $this->getKitchenOrders($station);

    $data = $orders->map(function ($order) {
        return [
            'id'           => $order->id,
            'order_number' => $order->order_number,
            'table'        => $order->table_code,
            'customer'     => $order->customer_name,
            'status'       => $order->status,
            'notes'        => $order->notes,
            'created_at'   => $order->created_at->timestamp,
            'items'        => $order->items->map(fn($item) => [
                'id'           => $item->id,
                'name'         => $item->item_name,
                'quantity'     => $item->quantity,
                'is_done'      => $item->is_done,
                'is_served'    => $item->is_served,
                'station'      => $item->station,
                'temperature'  => $item->temperature,
                'sugar_level'  => $item->sugar_level,
                'size'         => $item->size,
                'item_notes'   => $item->item_notes,
                'addons'       => $item->addons->pluck('name'),
            ]),
        ];
    });

    return response()->json($data)->header('Cache-Control', 'no-store');
}
```

### 3e. Rework `markDone()`

After marking an item done, only auto-advance to `ready` if ALL items (across all stations) are done:

```php
public function markDone(OrderItem $orderItem)
{
    $user = auth()->user();
    if (!$user->canHandleStation($orderItem->station)) {
        abort(403, 'Item ini bukan bagian stasiun Anda.');
    }

    $orderItem->update(['is_done' => true, 'is_served' => true]);

    $order = $orderItem->order;
    if ($order->isFullyDone() && $order->status === 'preparing') {
        $order->update(['status' => 'ready']);
    } elseif ($order->status === 'pending') {
        $order->update(['status' => 'preparing']);
    }

    AuditLog::create([...]);
}
```

### 3f. Rework `markAllDone()`

Scope bulk-done to the current station only (unless "all"):

```php
public function markAllDone(Order $order)
{
    $station = $this->resolveStation();

    $items = $order->items()->where('is_done', false);
    if ($station && $station !== 'all') {
        $items->forStation($station);
    }
    $items->update(['is_done' => true, 'is_served' => true]);

    if ($order->isFullyDone() && $order->status === 'preparing') {
        $order->update(['status' => 'ready']);
    }
}
```

### 3g. `OwnerController` — Add station to staff CRUD

In `cashierStore()`:
```php
$validated = $request->validate([
    // ...existing...
    'station' => 'nullable|in:bar,kitchen,all',
]);
// after creating user:
$user->station = $request->input('station');
$user->save();
```

In `cashierUpdate()`:
```php
$validated['station'] = $request->input('station');
```

---

## Phase 4: View — KDS Blade

### 4a. `resources/views/kitchen/index.blade.php`

**Station indicator** — show which station the logged-in user is viewing:

```html
@if($station && $station !== 'all')
<div class="mb-4 px-4 py-2 bg-blue-50 ... rounded-lg">
    Stasiun: <strong>{{ $station === 'bar' ? 'Bar (Minuman)' : 'Dapur (Makanan)' }}</strong>
</div>
@endif
```

**Item filtering** — the controller already filtered items per-station, so the existing blade loop `$order->items` naturally shows only relevant items. No blade-level filtering needed.

**Stats cards** — update labels to show item counts:
- "Belum Selesai" (pending items)
- "Sudah Selesai" (done items)  
- "Siap Disajikan" (ready orders)

**JavaScript polling** — pass `$station` to JS so the poll URL can include it (or rely on server-side session — simpler, no URL change needed).

**Audio** — only play notification when new orders appear for THIS station (already handled by the `seenOrderIds` diff logic; since the server only returns station-relevant orders, audio fires correctly).

### 4b. `resources/views/owner/cashiers.blade.php` — Add station dropdown

In the create/edit modal, add after the role selector:

```html
<div id="station-field" style="display:none">
    <label>Stasiun</label>
    <select name="station" class="...">
        <option value="all">Semua (Helper)</option>
        <option value="bar">Bar (Minuman)</option>
        <option value="kitchen">Dapur (Makanan)</option>
    </select>
</div>
```

Show/hide via JS: only visible when `role === 'kitchen'`.

---

## Phase 5: Seeder Updates

### `DatabaseSeeder.php`

Update the kitchen user:

```php
User::create([
    'name' => 'Pak Dapur',
    'email' => 'dapur@cafe.com',
    'password' => Hash::make('dapur123'),
    'role' => 'kitchen',
    'station' => 'kitchen',   // NEW
    'owner_id' => $owner->id,
    'is_active' => true,
]);
```

Add a bar staff user:

```php
User::create([
    'name' => 'Mbak Bar',
    'email' => 'bar@cafe.com',
    'password' => Hash::make('bar123'),
    'role' => 'kitchen',
    'station' => 'bar',       // NEW
    'owner_id' => $owner->id,
    'is_active' => true,
]);
```

### `TransactionSeeder.php`

Add `station` field to any kitchen users created there.

---

## Phase 6: Edge Cases & Business Rules

### 6.1 What if `menu_categories.type` is null?

The `OrderItem::station` accessor defaults to `'kitchen'` for null/unknown types. The `scopeForStation('kitchen')` includes `orWhereNull('type')`. This ensures food-like items without a category aren't lost.

### 6.2 Order completion with split stations

- Bar marks all drink items done → order stays `preparing` (food items still pending).
- Kitchen marks all food items done → `isFullyDone()` returns true → order auto-transitions to `ready`.
- Only when ALL items across ALL stations are done does the order become `ready`.
- Cashier then closes it to `completed`.

### 6.3 Helper ("all" station) behavior

- Sees all items from all stations.
- "Semua Siap" button marks only items visible to them (which is all items).
- Can mark any individual item done.
- Station check in `markDone()` passes because `canHandleStation()` returns true for `station = all`.

### 6.4 Owner/Superadmin viewing kitchen

- `resolveStation()` returns `null` for these roles.
- `getKitchenOrders(null)` applies no station filter → sees everything.
- Can mark any item done (station check skipped for non-kitchen roles).

### 6.5 Menu item moved between categories

If an admin reassigns a menu from a drinks category to a food category, all future orders reflect the new station. Existing order items (with `menu_id` snapshot) will also reflect the change since we join through the live `menus.menu_category_id` relationship, not a snapshot. This is acceptable because category reassignment is rare.

If this is undesirable, consider adding a `station` snapshot column to `order_items` at order creation time. This adds complexity and is recommended only if menu reassignment is frequent.

### 6.6 Order with zero items for a station

`getKitchenOrders()` uses `whereHas('items', ...)` so an order only appears for a station if it has at least one matching item. Bar staff never see food-only orders.

### 6.7 `markServed()` behavior

Currently `markServed` toggles `is_served` independently of `is_done`. With stations, the same logic applies — any staff member with access to the item (via their station) can toggle served. No station-specific changes needed here.

---

## File Change Summary

| File | Action | Description |
|------|--------|-------------|
| `database/migrations/2026_06_25_000001_add_station_to_users_table.php` | CREATE | Add `station` enum column |
| `app/Models/User.php` | EDIT | Add `canHandleStation()` method |
| `app/Models/OrderItem.php` | EDIT | Add `station` accessor, `scopeForStation` |
| `app/Models/Order.php` | EDIT | Add `isFullyDone()` method |
| `app/Http/Controllers/KitchenController.php` | EDIT | Rewrite `getKitchenOrders`, `getKitchenStats`, `index`, `indexData`, `markDone`, `markAllDone`; add `resolveStation` |
| `app/Http/Controllers/OwnerController.php` | EDIT | Add `station` to `cashierStore`, `cashierUpdate` validation |
| `resources/views/kitchen/index.blade.php` | EDIT | Add station indicator, update stats display |
| `resources/views/owner/cashiers.blade.php` | EDIT | Add station dropdown to staff form |
| `database/seeders/DatabaseSeeder.php` | EDIT | Add `station` to kitchen user, add bar user |

---

## Implementation Order

1. Migration → run `php artisan migrate`
2. Models (User, OrderItem, Order)
3. KitchenController rework
4. OwnerController staff form update
5. Blade views (kitchen KDS + owner cashiers)
6. Seeders
7. Manual test with the scenario from requirements

---

## Testing Checklist

- [ ] Login as kitchen user (station=kitchen) → only food items visible
- [ ] Login as bar user (station=bar) → only drink items visible
- [ ] Login as all/helper → everything visible
- [ ] Owner/superadmin → everything visible
- [ ] Mark item done → only advances order to ready when ALL items across stations are done
- [ ] "Semua Siap" only marks items for current station
- [ ] Audio notification only fires for new orders containing station-relevant items
- [ ] Stats show correct per-station counts
- [ ] Staff form shows/hides station dropdown based on role selection
- [ ] Existing kitchen user with null station behaves as "all"

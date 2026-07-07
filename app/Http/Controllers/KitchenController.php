<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class KitchenController extends Controller
{
    private function resolveStation(): ?string
    {
        $user = auth()->user();
        if (in_array($user->role, ['owner', 'superadmin'])) return null;
        return $user->station ?? 'all';
    }

    private function getBatchQueue(?string $station): Collection
    {
        $items = OrderItem::with(['menu.menuCategory', 'addons', 'order.table'])
            ->whereHas('order', fn($q) => $q->where('status', 'preparing'))
            ->where('is_done', false)
            ->when($station && $station !== 'all', fn($q) => $q->forStation($station))
            ->get();

        return $items->groupBy(fn($item) => $item->item_name ?? $item->menu?->name ?? 'Unknown')
            ->map(function ($group, $itemName) {
                $totalQty = $group->sum('quantity');

                $tableBreakdown = $group->groupBy(fn($item) => $item->order->table_code ?? '-')
                    ->map(fn($items, $table) => "$table: " . $items->sum('quantity'))
                    ->implode(' · ');

                return [
                    'item_name'        => $itemName,
                    'total_quantity'   => $totalQty,
                    'table_breakdown'  => $tableBreakdown,
                    'order_item_ids'   => $group->pluck('id')->toArray(),
                    'station'          => $group->first()->station,
                    'size'             => $group->first()->size,
                    'temperature'      => $group->first()->temperature,
                    'sugar_level'      => $group->first()->sugar_level,
                    'item_notes'       => $group->pluck('item_notes')->filter()->unique()->implode(', '),
                    'addons'           => $group->first()->addons->pluck('name')->toArray(),
                    'first_created_at' => $group->min(fn($i) => $i->order->created_at)->timestamp,
                ];
            })
            ->sortBy([
                ['total_quantity', 'desc'],
                ['first_created_at', 'asc'],
            ])
            ->values();
    }

    private function getKitchenStats(?string $station): array
    {
        $pendingItems = OrderItem::whereHas('order', fn($q) => $q->where('status', 'preparing'))
            ->where('is_done', false)
            ->when($station && $station !== 'all', fn($q) => $q->forStation($station))
            ->count();

        $doneItems = OrderItem::whereHas('order', fn($q) => $q->where('status', 'preparing'))
            ->where('is_done', true)
            ->when($station && $station !== 'all', fn($q) => $q->forStation($station))
            ->count();

        $activeBatches = OrderItem::whereHas('order', fn($q) => $q->where('status', 'preparing'))
            ->where('is_done', false)
            ->when($station && $station !== 'all', fn($q) => $q->forStation($station))
            ->get()
            ->groupBy(fn($i) => $i->item_name ?? $i->menu?->name)
            ->count();

        return [
            'pending_items'   => $pendingItems,
            'done_items'      => $doneItems,
            'active_batches'  => $activeBatches,
        ];
    }

    public function index()
    {
        $station = $this->resolveStation();
        $batches = $this->getBatchQueue($station);
        $stats = $this->getKitchenStats($station);

        return view('kitchen.index', compact('batches', 'stats', 'station'));
    }

    public function indexData()
    {
        $station = $this->resolveStation();
        $batches = $this->getBatchQueue($station);
        $stats = $this->getKitchenStats($station);

        return response()->json([
            'batches' => $batches,
            'stats' => $stats,
            'station' => $station,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function orders()
    {
        return $this->index();
    }

    public function markBatchDone(Request $request)
    {
        $request->validate([
            'order_item_ids' => 'required|array',
            'order_item_ids.*' => 'exists:order_items,id',
        ]);

        $user = auth()->user();
        $ids = $request->input('order_item_ids');

        $items = OrderItem::with(['menu.menuCategory', 'order'])->whereIn('id', $ids)->get();

        foreach ($items as $item) {
            if (!$user->canHandleStation($item->station)) {
                abort(403, 'Item ini bukan bagian stasiun Anda.');
            }
        }

        OrderItem::whereIn('id', $ids)->update(['is_done' => true, 'is_served' => true]);

        $orderIds = $items->pluck('order_id')->unique();
        foreach ($orderIds as $orderId) {
            $order = Order::find($orderId);
            if ($order && $order->isFullyDone() && $order->status === 'preparing') {
                $order->update(['status' => 'ready']);
            }
        }

        $itemName = $items->first()->item_name ?? $items->first()->menu?->name ?? 'Item';
        AuditLog::log($user, 'kitchen_batch_done', 'order_items', implode(',', $ids),
            "Batch selesai: {$itemName} x{$items->sum('quantity')}");

        return back()->with('success', 'Batch selesai!');
    }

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
        }

        AuditLog::log($user, 'kitchen_done', 'order_item', $orderItem->id,
            "Item {$orderItem->item_name} selesai dimasak");

        return back()->with('success', 'Item selesai!');
    }

    public function markServed(OrderItem $orderItem)
    {
        $toggle = !$orderItem->is_served;
        $orderItem->update(['is_served' => $toggle, 'is_done' => $toggle]);

        $order = $orderItem->order;
        $allServed = $order->items()->where('is_served', false)->count() === 0;

        if ($allServed && in_array($order->status, ['pending', 'preparing'])) {
            $order->update(['status' => 'ready']);
        } elseif (!$allServed && $order->status === 'ready') {
            $order->update(['status' => 'preparing']);
        }

        return back();
    }
}

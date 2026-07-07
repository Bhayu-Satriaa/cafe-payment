{{-- Isi struk (#receipt). Dipakai oleh cashier/receipt.blade.php dan
     cashier/receipt-bare.blade.php (fetch print dari dashboard/history). --}}
<div id="receipt" class="bg-white border border-stone-200 rounded-xl p-6 text-stone-900 font-mono text-xs leading-relaxed">
    <div class="text-center border-b border-dashed border-stone-300 pb-3 mb-3">
        @if($siteLogoUrl)
        <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" crossorigin="anonymous" style="width:48px;height:48px;border-radius:50%;object-fit:cover;border:1px solid #e7e5e4;display:block;margin:0 auto 8px;">
        @else
        <div style="width:48px;height:48px;border-radius:50%;border:2px solid #1c1917;color:#1c1917;font-size:20px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 8px;">{{ $siteInitial }}</div>
        @endif
        <div class="text-base font-extrabold tracking-widest uppercase">{{ $siteName }}</div>
        <div class="text-[11px] text-stone-500 mt-1">Struk Pembayaran</div>
    </div>

    <div class="mb-3 text-[11px] space-y-0.5">
        <div class="flex justify-between">
            <span class="text-stone-500">No. Order</span>
            <span class="font-bold">{{ $order->order_number }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-stone-500">Meja</span>
            <span>{{ $order->is_takeaway ? 'Take Away' : $order->table_code }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-stone-500">Tanggal</span>
            <span>{{ $order->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-stone-500">Kasir</span>
            <span>{{ $order->user?->name ?? '-' }}</span>
        </div>
        @if($order->customer_name)
        <div class="flex justify-between">
            <span class="text-stone-500">Pelanggan</span>
            <span>{{ $order->customer_name }}</span>
        </div>
        @endif
    </div>

    <div class="border-t border-dashed border-stone-300 mb-2"></div>

    <div class="flex font-bold text-[11px] py-1 border-b border-stone-200 mb-1">
        <span class="w-7 shrink-0">Qty</span>
        <span class="flex-1">Item</span>
        <span class="w-20 text-right">Harga</span>
    </div>

    @foreach($order->items as $item)
    @php
        $sizeDiff = 0;
        if ($item->size && $item->menu && $item->menu->sizes) {
            foreach ($item->menu->sizes as $s) {
                if (($s['name'] ?? null) === $item->size) { $sizeDiff = (int) ($s['price_diff'] ?? 0); break; }
            }
        }
        $base = (int) $item->price - $sizeDiff;
    @endphp
    <div class="py-0.5 border-b border-dotted border-stone-200">
        <div class="flex">
            <span class="w-7 shrink-0">{{ $item->quantity }}</span>
            <span class="flex-1 font-semibold">{{ $item->item_name ?? $item->menu?->name ?? '—' }}</span>
            <span class="w-20 text-right">Rp{{ number_format($base, 0, ',', '.') }}</span>
        </div>

        @include('partials.item-breakdown-receipt', ['item' => $item])

        @if($item->temperature || $item->sugar_level || $item->item_notes)
        <div class="pl-7 text-[10px] text-stone-500 space-y-0.5 mt-0.5">
            @php
                $detail = [];
                if ($item->temperature) $detail[] = $item->temperature === 'hot' ? 'Hot' : 'Cold';
                if ($item->sugar_level) $detail[] = $item->sugar_level === 'normal' ? 'Normal Sugar' : ($item->sugar_level === 'less' ? 'Less Sugar' : 'No Sugar');
            @endphp
            @if(!empty($detail))<div>{{ implode(' · ', $detail) }}</div>@endif
            @if($item->item_notes)<div>Catatan: {{ $item->item_notes }}</div>@endif
        </div>
        @endif
    </div>
    @endforeach

    @if($order->notes)
    <div class="mt-1.5 text-[10px] text-stone-500 italic">
        Catatan: {{ $order->notes }}
    </div>
    @endif

    <div class="border-t border-dashed border-stone-300 mt-2 pt-1.5">
        <div class="flex justify-between text-[11px]">
            <span class="text-stone-500">Subtotal</span>
            <span>Rp{{ number_format($order->total, 0, ',', '.') }}</span>
        </div>
        @if($order->unique_code > 0)
        <div class="flex justify-between text-[11px]">
            <span class="text-stone-500">Fee</span>
            <span>Rp{{ number_format($order->unique_code, 0, ',', '.') }}</span>
        </div>
        @endif
        <div class="flex justify-between text-sm font-extrabold border-t-2 border-stone-900 pt-1 mt-1">
            <span>TOTAL</span>
            <span>Rp{{ number_format($order->total + $order->unique_code, 0, ',', '.') }}</span>
        </div>
    </div>

    <div class="mt-2 text-[11px] space-y-0.5">
        <div class="flex justify-between">
            <span class="text-stone-500">Pembayaran</span>
            <span>{{ $order->payment_method === 'qris' ? 'QRIS' : 'Tunai' }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-stone-500">Status</span>
            <span class="font-semibold">Lunas</span>
        </div>
    </div>

    <div class="text-center border-t border-dashed border-stone-300 mt-3 pt-3 text-[10px] text-stone-500">
        <div>Terima kasih telah berbelanja</div>
        <div class="mt-0.5">{{ $order->created_at->format('d M Y H:i') }}</div>
        @if(!empty($siteOwner?->cafe_address))
        <div class="mt-1.5 border-t border-dotted border-stone-200 pt-1.5">{{ $siteOwner->cafe_address }}</div>
        @endif
        @if(!empty($siteOwner?->cafe_wifi))
        <div class="mt-0.5">WiFi: {{ $siteOwner->cafe_wifi }}</div>
        @endif
    </div>
</div>

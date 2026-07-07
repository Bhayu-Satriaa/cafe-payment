@extends('layouts.admin')

@section('title', 'Dashboard Kasir')
@section('header', 'Dashboard Kasir')
@section('subtitle', 'Ringkasan pesanan dan meja aktif')

@php
$stats = $stats ?? ['pending' => 0, 'awaiting_verification' => 0, 'preparing' => 0, 'ready' => 0, 'today_total' => 0, 'today_orders' => 0];
$orders = $orders ?? collect();
$openTablesCount = is_numeric($openTables) ? (int) $openTables : ($openTables instanceof \Illuminate\Support\Collection ? $openTables->count() : 0);
@endphp

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
    <div class="bg-white border border-stone-200/70 rounded-lg p-4">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider">Menunggu</div>
        <div id="stat-pending" class="text-3xl font-light text-stone-900 mt-2 tabular-nums">{{ $stats['pending'] }}</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider">Verifikasi</div>
        <div id="stat-verify" class="text-3xl font-light text-amber-700 mt-2 tabular-nums">{{ $stats['awaiting_verification'] }}</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider">Dipersiapkan</div>
        <div id="stat-preparing" class="text-3xl font-light text-stone-900 mt-2 tabular-nums">{{ $stats['preparing'] }}</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider">Siap</div>
        <div id="stat-ready" class="text-3xl font-light text-emerald-700 mt-2 tabular-nums">{{ $stats['ready'] }}</div>
    </div>
</div>

<div class="mb-3 flex items-center justify-between">
    <h2 class="text-base font-medium text-stone-900">Pesanan Aktif</h2>
    <span class="text-xs text-stone-500">{{ $orders->count() }} pesanan</span>
</div>

<div id="ordersContainer" class="space-y-3">
@forelse($orders as $order)
    @php
    $statusLabel = match(true) {
        $order->payment_status === 'unpaid' && !$order->is_takeaway => 'Open Bill',
        $order->payment_status === 'unpaid' => 'Bayar Dulu',
        default => match($order->status) {
            'pending' => 'Menunggu',
            'preparing' => 'Disiapkan',
            'ready' => 'Siap',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => $order->status,
        },
    };
    $statusClass = match($order->status) {
        'pending' => 'bg-stone-100 text-stone-700',
        'preparing' => 'bg-stone-100 text-stone-700',
        'ready' => 'bg-emerald-50 text-emerald-700',
        'completed' => 'bg-stone-100 text-stone-500',
        'cancelled' => 'bg-red-50 text-red-700',
        default => 'bg-stone-100 text-stone-700',
    };
    $paymentLabel = match($order->payment_status) {
        'paid' => 'Lunas',
        'awaiting_verification' => 'Verifikasi',
        'unpaid' => 'Belum Bayar',
        default => $order->payment_status,
    };
    $paymentClass = match($order->payment_status) {
        'paid' => 'bg-emerald-50 text-emerald-700',
        'awaiting_verification' => 'bg-amber-50 text-amber-700',
        'unpaid' => 'bg-red-50 text-red-700',
        default => 'bg-stone-100 text-stone-700',
    };
    @endphp
    <div class="bg-white border border-stone-200/70 rounded-lg p-5">
        <div class="flex justify-between items-start gap-3 mb-3 flex-wrap">
            <div>
                <div class="font-semibold text-stone-900">{{ $order->order_number }}</div>
                <div class="text-sm text-stone-500 mt-0.5">
                    {{ $order->is_takeaway ? '🛍️ Take Away' : '🪑 Meja '.$order->table_code }}
                </div>
            </div>
            <div class="flex gap-1.5 flex-wrap">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium {{ $statusClass }}">{{ $statusLabel }}</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium {{ $paymentClass }}">{{ $paymentLabel }}</span>
            </div>
        </div>

        <div class="mb-3 space-y-1.5">
            @foreach($order->items as $item)
            @php
                $sizeDiff = 0;
                if ($item->size && $item->menu && $item->menu->sizes) {
                    foreach ($item->menu->sizes as $s) {
                        if (($s['name'] ?? null) === $item->size) { $sizeDiff = (int) ($s['price_diff'] ?? 0); break; }
                    }
                }
                $base = (int) $item->price - $sizeDiff;          // harga dasar per unit
                $hasBreakdown = $sizeDiff > 0 || $item->addons->count();
            @endphp
            <div class="py-2.5 {{ !$loop->last ? 'border-b border-stone-100' : '' }}">
                <div class="flex items-start gap-2 text-sm">
                    <form action="{{ route('cashier.item.served', $item) }}" method="POST" class="flex-1 min-w-0 flex items-start gap-2 cursor-pointer" onclick="event.preventDefault();this.submit()">
                        @csrf
                        <span class="text-stone-400 shrink-0 mt-0.5 {{ $item->is_served ? 'line-through opacity-50' : '' }}">{{ $item->quantity }}×</span>
                        <div class="flex-1 min-w-0">
                            <span class="text-stone-900 font-medium {{ $item->is_served ? 'line-through opacity-50' : '' }}">{{ $item->item_name ?? $item->menu?->name ?? '-' }}</span>
                            @if($item->temperature || $item->sugar_level)
                            <div class="flex gap-1 mt-1 flex-wrap">
                                @if($item->temperature)<span class="text-xs px-2 py-0.5 rounded-md font-medium {{ $item->temperature === 'hot' ? 'bg-red-50 text-red-700' : 'bg-blue-50 text-blue-700' }}">{{ $item->temperature === 'hot' ? '🔥 Hot' : '❄️ Cold' }}</span>@endif
                                @if($item->sugar_level)<span class="text-xs px-2 py-0.5 rounded-md font-medium {{ $item->sugar_level === 'normal' ? 'bg-stone-100 text-stone-600' : 'bg-amber-50 text-amber-700' }}">🍬 {{ $item->sugar_level === 'normal' ? 'Normal Sugar' : ($item->sugar_level === 'less' ? 'Less Sugar' : 'No Sugar') }}</span>@endif
                            </div>
                            @endif
                        </div>
                    </form>
                    <span class="text-stone-900 font-semibold tabular-nums text-sm mt-0.5 shrink-0">Rp {{ number_format($base, 0, ',', '.') }}</span>
                    @if($order->payment_status === 'unpaid')
                    <form action="{{ route('cashier.item.delete', $item) }}" method="POST" onsubmit="return confirm('Hapus?')">
                        @csrf @method('DELETE')
                        <button class="tbl-btn text-sm border border-red-200/70 text-red-500 hover:bg-red-50 rounded-lg px-3 py-2 min-h-[44px] min-w-[44px]">🗑</button>
                    </form>
                    @endif
                </div>
                @php $perItem = (int) round($item->subtotal / max(1, $item->quantity)); @endphp
                @if($hasBreakdown || $item->quantity > 1)
                <div class="mt-1.5 ml-7 space-y-0.5 text-xs text-stone-500">
                    @if($sizeDiff > 0)
                    <div class="flex justify-between gap-2"><span>Ukuran {{ $item->size }}</span><span class="tabular-nums">+Rp {{ number_format($sizeDiff, 0, ',', '.') }}</span></div>
                    @endif
                    @foreach($item->addons as $addon)
                    <div class="flex justify-between gap-2"><span>+ {{ $addon->name }}</span><span class="tabular-nums">+Rp {{ number_format($addon->price, 0, ',', '.') }}</span></div>
                    @endforeach
                    @if($item->quantity > 1)
                        @if($hasBreakdown)
                        <div class="flex justify-between gap-2 text-stone-600"><span>Subtotal /porsi</span><span class="tabular-nums">Rp {{ number_format($perItem, 0, ',', '.') }}</span></div>
                        @endif
                        <div class="flex justify-between gap-2 pt-1 mt-0.5 border-t border-stone-100 text-stone-700 font-medium"><span>Total (× {{ $item->quantity }})</span><span class="tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span></div>
                    @else
                        <div class="flex justify-between gap-2 pt-1 mt-0.5 border-t border-stone-100 text-stone-700 font-medium"><span>Total</span><span class="tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span></div>
                    @endif
                </div>
                @endif
                @if($item->item_notes)
                <div class="text-xs text-amber-700 mt-1 italic ml-7">📝 {{ $item->item_notes }}</div>
                @endif
            </div>
            @endforeach
        </div>

        <div class="flex justify-between py-2 border-t border-stone-200 mb-4">
            <span class="font-medium text-stone-500 text-sm">Total</span>
            <span class="font-semibold text-stone-900 tabular-nums">Rp {{ number_format($order->total + $order->unique_code, 0, ',', '.') }}</span>
        </div>

        <div class="flex gap-2 flex-wrap">
            @if($order->payment_status === 'paid')
            <button onclick="printReceipt({{ $order->id }}, this)"
               class="inline-flex items-center justify-center gap-1 rounded-lg border border-stone-200/70 text-stone-600 hover:bg-stone-50 text-xs font-medium px-3 py-2.5 min-h-[44px] transition-colors">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Struk
            </button>
            <button onclick="printThermalReceipt({{ $order->id }}, this)"
               class="inline-flex items-center justify-center gap-1 rounded-lg border border-stone-200/70 text-stone-600 hover:bg-stone-50 text-xs font-medium px-3 py-2.5 min-h-[44px] transition-colors">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Thermal
            </button>
            @endif
            @if($order->payment_status === 'awaiting_verification')
            <form action="{{ route('cashier.order.verifyPayment', $order) }}" method="POST" class="flex-1 min-w-0">
                @csrf
                <button type="submit" class="w-full inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-3 min-h-[44px] transition-colors">
                    ✅ Verifikasi Bayar
                </button>
            </form>
            <form action="{{ route('cashier.order.cancel', $order) }}" method="POST" class="flex-1 min-w-0" onsubmit="return confirm('Tolak pembayaran ini?')">
                @csrf
                <button type="submit" class="w-full inline-flex items-center justify-center rounded-lg border border-stone-200/70 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-3 min-h-[44px] transition-colors">
                    ❌ Tolak
                </button>
            </form>
            @endif

            @if($order->status === 'pending' && $order->payment_status === 'unpaid')
            <button onclick="openBayarModal({{ $order->id }},{{ $order->total + $order->unique_code }})" class="flex-1 inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-3 min-h-[44px] transition-colors tbl-btn">
                💰 Bayar Tunai
            </button>
            @elseif($order->status === 'pending' && $order->payment_status === 'paid')
            <form action="{{ route('cashier.order.status', $order) }}" method="POST" class="flex-1 min-w-0">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="preparing">
                <button type="submit" class="w-full inline-flex items-center justify-center rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-3 min-h-[44px] transition-colors">
                    🍳 Siapkan
                </button>
            </form>
            @elseif($order->status === 'preparing')
            <form action="{{ route('cashier.order.status', $order) }}" method="POST" class="flex-1 min-w-0">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="ready">
                <button type="submit" class="w-full inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-3 min-h-[44px] transition-colors">
                    🍽️ Tandai Siap
                </button>
            </form>
            @elseif($order->status === 'ready')
            <form action="{{ route('cashier.order.status', $order) }}" method="POST" class="flex-1 min-w-0">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="completed">
                <button type="submit" class="w-full inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-3 min-h-[44px] transition-colors">
                    ✅ Selesai
                </button>
            </form>
            @endif

            @if($order->payment_status === 'unpaid')
            <form action="{{ route('cashier.order.cancel', $order) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?')">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-red-200/70 text-red-600 hover:bg-red-50 text-sm font-medium px-4 py-3 min-h-[44px] transition-colors">
                    ❌
                </button>
            </form>
            @endif
        </div>
    </div>
@empty
    <div class="bg-white border border-stone-200/70 rounded-lg p-12 text-center">
        <div class="text-4xl mb-3 opacity-40">📦</div>
        <p class="text-base font-medium text-stone-900">Tidak ada pesanan aktif</p>
        <p class="text-sm text-stone-500 mt-1">Pesanan baru akan muncul di sini</p>
    </div>
@endforelse
</div>
@endsection

<div id="print-container" class="hidden"></div>

<div id="bayarModal" class="fixed inset-0 z-[999] items-center justify-center bg-stone-900/50 p-4" style="display:none">
    <div class="bg-white rounded-lg border border-stone-200/70 p-6 max-w-[380px] w-full">
        <h3 id="modalTitle" class="text-base font-semibold text-stone-900 mb-1">💰 Pembayaran</h3>
        <div id="modalItems" class="text-xs text-stone-500 mb-3 space-y-0.5 max-h-[150px] overflow-y-auto"></div>
        <div class="flex justify-between text-xs text-stone-500 mb-1">
            <span>Subtotal</span><span id="modalNet" class="tabular-nums">Rp 0</span>
        </div>
        <div id="modalFeeRow" class="flex justify-between text-xs text-amber-700 mb-2" style="display:none">
            <span>Biaya Platform</span><span id="modalFee" class="tabular-nums">Rp 0</span>
        </div>
        <div id="modalQrisNote" class="text-xs text-amber-700 mb-2" style="display:none">Kode unik QRIS (Rp 100-200) akan ditambahkan otomatis</div>
        <div class="flex justify-between text-sm font-semibold text-stone-900 mb-4 pt-2 border-t border-stone-200">
            <span>Total</span><strong id="modalTotal" class="tabular-nums">Rp 0</strong>
        </div>
        <div class="mb-3">
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Metode Pembayaran</label>
            <div class="flex gap-2">
                <label id="labelCash" class="flex-1 flex items-center gap-2 px-4 py-3 rounded-xl border-2 border-stone-900 bg-stone-900 text-white cursor-pointer transition-colors min-h-[48px]" onclick="setPayMethod('cash')">
                    <span class="text-lg">💰</span><span class="font-semibold text-sm">Tunai</span>
                </label>
                <label id="labelQris" class="flex-1 flex items-center gap-2 px-4 py-3 rounded-xl border-2 border-stone-200 cursor-pointer transition-colors min-h-[48px]" onclick="setPayMethod('qris')">
                    <span class="text-lg">💳</span><span class="font-semibold text-sm">QRIS</span>
                </label>
            </div>
        </div>
        <div id="cashSection" class="mb-3">
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Uang Dibayar</label>
            <input type="number" id="modalBayar" placeholder="Jumlah uang" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-lg text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[52px]" oninput="hitungKembalian()">
        </div>
        <div id="kembalianInfo" class="mb-4 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm" style="display:none">
            <span class="text-emerald-700">Kembalian: <strong id="modalKembalian" class="text-emerald-800"></strong></span>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="closeBayarModal()" class="flex-1 rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-3 min-h-[48px] transition-colors">Batal</button>
            <form id="bayarForm" method="POST" class="flex-1">
                @csrf
                <input type="hidden" id="bayarPayMethod" name="payment_method" value="cash">
                <button type="submit" id="btnBayar" disabled class="w-full rounded-full bg-stone-300 text-stone-500 cursor-not-allowed text-sm font-medium px-5 py-3 min-h-[48px] transition-colors">Bayar</button>
            </form>
        </div>
    </div>
</div>

@push('styles')
<style>
@media print {
    @page { margin: 5mm; }
    html, body { overflow: visible !important; height: auto !important; background: #fff !important; }
    body.printing > *:not(#print-container) { display: none !important; }
    body.printing #print-container {
        display: block !important;
        width: 100%;
        filter: none !important;
        -webkit-filter: none !important;
        page-break-inside: avoid;
        break-inside: avoid;
    }
    #print-container #receipt {
        filter: none !important;
        -webkit-filter: none !important;
        box-shadow: none !important;
        border: none !important;
    }
}
</style>
@endpush

@push('scripts')
<style>.tbl-btn{cursor:pointer;touch-action:manipulation;} .served-form,.served-form *{outline:none!important;-webkit-tap-highlight-color:transparent}
@keyframes btnspin { to { transform: rotate(360deg); } }
.btn-spinner { display:inline-block; width:16px; height:16px; border:2px solid currentColor; border-right-color:transparent; border-radius:50%; animation: btnspin .6s linear infinite; vertical-align:middle; }</style>
<script>
@php
$user = auth()->user();
$notifTone = $user->isOwner() ? ($user->notification_tone ?? 'sound') : ($user->owner?->notification_tone ?? 'sound');
@endphp

var notifTone = @json($notifTone);
var seenOrderIds = new Set(@json($orders->pluck('id')->toArray()));
var pendingNotification = false;

function playNotificationTone(tone) {
    if (tone === 'none') return;
    if (!window._audioUnlocked) { pendingNotification = true; window._pendingTone = true; return; }
    window.playNotifSound();
}

document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
        if (pendingNotification && notifTone !== 'none' && window._audioUnlocked) {
            pendingNotification = false;
            window.playNotifSound();
        }
        poll();
    }
});

function statusLabel(s, ps, tbl) {
    if (ps === 'unpaid') return tbl==='TAKEAWAY' ? 'Bayar Dulu' : 'Open Bill';
    return {pending:'Menunggu',preparing:'Disiapkan',ready:'Siap',completed:'Selesai',cancelled:'Dibatalkan'}[s]||s;
}
function paymentLabel(ps) {
    return {paid:'Lunas',awaiting_verification:'Verifikasi',unpaid:'Belum Bayar'}[ps]||ps;
}
function methodLabel(pm) { return pm==='qris'?'💳 QRIS':'💰 Tunai'; }
function badgeClass(type, val) {
    if (type === 'status') {
        return {pending:'bg-stone-100 text-stone-700',preparing:'bg-stone-100 text-stone-700',ready:'bg-emerald-50 text-emerald-700',completed:'bg-stone-100 text-stone-500',cancelled:'bg-red-50 text-red-700'}[val]||'bg-stone-100 text-stone-700';
    }
    return {paid:'bg-emerald-50 text-emerald-700',awaiting_verification:'bg-amber-50 text-amber-700',unpaid:'bg-red-50 text-red-700'}[val]||'bg-stone-100 text-stone-700';
}
function formatRp(n) { return 'Rp ' + parseInt(n).toLocaleString('id-ID'); }

async function poll() {
    try {
        const resp = await fetch('{{ route("cashier.dashboard.data") }}', {
            credentials: 'same-origin',
            cache: 'no-store',
        });
        if (resp.status === 401 || (resp.redirected && resp.url.includes('/login'))) { location.reload(); return; }
        if (!resp.ok) return;
        const data = await resp.json();

        document.getElementById('stat-pending').textContent = data.stats.pending;
        document.getElementById('stat-verify').textContent = data.stats.awaiting_verification;
        document.getElementById('stat-preparing').textContent = data.stats.preparing;
        document.getElementById('stat-ready').textContent = data.stats.ready;

        var newCount = 0, newVerify = 0;
        data.orders.forEach(o => {
            if (!seenOrderIds.has(o.id)) {
                newCount++;
                if (o.payment_status === 'awaiting_verification') newVerify++;  // QRIS dibayar, perlu cek kasir
            }
        });
        if (newCount > 0) {
            data.orders.forEach(o => seenOrderIds.add(o.id));
            var arr = [...seenOrderIds];
            if (arr.length > 500) arr = arr.slice(arr.length - 500);
            localStorage.setItem('cafe_seen_ids', JSON.stringify(arr));
            // Bunyi/notif hanya untuk QRIS yang menunggu verifikasi (bayar tunai = orang datang sendiri)
            if (newVerify > 0) {
                playNotificationTone(notifTone);
                if (window.notifyNewOrder) window.notifyNewOrder(newVerify);
            }
        }
        if (window.updateOrderBadge) window.updateOrderBadge(data.stats.pending);

        const container = document.getElementById('ordersContainer');
        if (!data.orders.length) {
            container.innerHTML = '<div class="bg-white border border-stone-200 rounded-2xl p-12 text-center"><div class="text-4xl mb-3 opacity-40">📦</div><p class="text-base font-medium text-stone-900">Tidak ada pesanan aktif</p><p class="text-sm text-stone-500 mt-1">Pesanan baru akan muncul di sini</p></div>';
            return;
        }

        let html = '';
        data.orders.forEach(o => {
            const itemsHtml = o.items.map(i => {
                const done = (i.is_done || i.is_served) ? '✅ ' : '';
                const del = o.payment_status === 'unpaid' ? '<form action="/cashier/order-item/'+i.id+'" method="POST" style="display:inline" onsubmit="return confirm(\'Hapus?\')"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="_method" value="DELETE"><button class="tbl-btn text-sm border border-red-200 text-red-500 hover:bg-red-50 rounded-xl px-3 py-2 min-h-[44px] min-w-[44px]">🗑</button></form>' : '';
                var qty = i.quantity;
                var base = i.price - (i.size_diff || 0);   // harga dasar per unit (tanpa ukuran)
                // chip modifier non-harga (suhu & gula)
                let tags = '';
                if (i.temperature) tags += '<span class="text-xs px-2 py-0.5 rounded-full font-medium '+(i.temperature==='hot'?'bg-red-50 text-red-700':'bg-blue-50 text-blue-700')+'">'+(i.temperature==='hot'?'🔥 Hot':'❄️ Cold')+'</span>';
                if (i.sugar_level) tags += '<span class="text-xs px-2 py-0.5 rounded-full font-medium '+(i.sugar_level==='normal'?'bg-stone-100 text-stone-600':'bg-amber-50 text-amber-700')+'">🍬 '+(i.sugar_level==='normal'?'Normal Sugar':i.sugar_level==='less'?'Less Sugar':'No Sugar')+'</span>';
                const tagLine = tags ? '<div class="flex gap-1 mt-1 flex-wrap">'+tags+'</div>' : '';
                // rincian (semua PER PORSI): header = harga dasar/porsi, lalu tambahan/porsi,
                // lalu Subtotal/porsi (kalau qty>1) dan Total (×qty)
                var perItem = Math.round(i.subtotal / qty);   // dasar + ukuran + add-on, per porsi
                var hasAddition = (i.size_diff > 0) || (i.addons && i.addons.length);
                var rows = '';
                if (hasAddition) {
                    if (i.size_diff > 0) rows += '<div class="flex justify-between gap-2"><span>Ukuran '+escapeHtml(i.size||'')+'</span><span class="tabular-nums">+'+formatRp(i.size_diff)+'</span></div>';
                    if (i.addons) i.addons.forEach(function(a){ rows += '<div class="flex justify-between gap-2"><span>+ '+escapeHtml(a.name)+'</span><span class="tabular-nums">+'+formatRp(a.price)+'</span></div>'; });
                }
                if (qty > 1) {
                    if (hasAddition) rows += '<div class="flex justify-between gap-2 text-stone-600"><span>Subtotal /porsi</span><span class="tabular-nums">'+formatRp(perItem)+'</span></div>';
                    rows += '<div class="flex justify-between gap-2 pt-1 mt-0.5 border-t border-stone-100 text-stone-700 font-medium"><span>Total (× '+qty+')</span><span class="tabular-nums">'+formatRp(i.subtotal)+'</span></div>';
                } else if (hasAddition) {
                    rows += '<div class="flex justify-between gap-2 pt-1 mt-0.5 border-t border-stone-100 text-stone-700 font-medium"><span>Total</span><span class="tabular-nums">'+formatRp(i.subtotal)+'</span></div>';
                }
                const breakdownLine = rows ? '<div class="mt-1.5 ml-7 space-y-0.5 text-xs text-stone-500">'+rows+'</div>' : '';
                const noteLine = i.item_notes ? '<div class="text-xs text-amber-700 mt-1 italic ml-7">📝 '+escapeHtml(i.item_notes)+'</div>' : '';
                return '<div class="py-2.5 border-b border-stone-100 last:border-0">'
                    + '<div class="flex items-start gap-2 text-sm">'
                    + '<form action="/cashier/order-item/'+i.id+'/served" method="POST" class="flex-1 min-w-0 flex items-start gap-2 served-form"><input type="hidden" name="_token" value="{{ csrf_token() }}">'
                    + '<span class="text-stone-400 cursor-pointer mt-0.5 shrink-0">'+qty+'×</span>'
                    + '<div class="flex-1 min-w-0"><span class="text-stone-900 font-medium cursor-pointer">'+done+escapeHtml(i.name)+'</span>'+tagLine+'</div></form>'
                    + '<span class="text-stone-900 font-semibold tabular-nums text-sm mt-0.5 shrink-0">'+formatRp(base)+'</span>'+del
                    + '</div>'+breakdownLine+noteLine+'</div>';
            }).join('');

            // Store item list for payment modal
            billItemsMap[o.id] = o.items.map(i => '<div class="flex justify-between text-xs"><span>'+i.quantity+'× '+escapeHtml(i.name)+'</span><span class="tabular-nums ml-2">'+formatRp(i.subtotal)+'</span></div>').join('');

            let btns = '';
            if (o.payment_status === 'awaiting_verification') {
                btns += '<form action="/cashier/order/'+o.id+'/verify-payment" method="POST" class="flex-1 min-w-0"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button class="w-full rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-3 min-h-[44px]">✅ Verifikasi Bayar</button></form>';
                btns += '<form action="/cashier/order/'+o.id+'/cancel" method="POST" class="flex-1 min-w-0" onsubmit="return confirm(\'Tolak?\')"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button class="w-full rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-3 min-h-[44px]">❌ Tolak</button></form>';
            } else if (o.payment_status === 'unpaid') {
                btns += '<button onclick="openBayarModal('+o.id+','+o.total+','+o.unique_code+')" class="flex-1 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-3 min-h-[44px] tbl-btn">💳 Bayar</button>';
                btns += '<form action="/cashier/order/'+o.id+'/cancel" method="POST" onsubmit="return confirm(\'Batalkan?\')"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button class="rounded-full border border-red-200 text-red-600 hover:bg-red-50 text-sm font-medium px-4 py-3 min-h-[44px]">❌</button></form>';
            } else if (o.status === 'pending') {
                btns += '<form action="/cashier/order/'+o.id+'/status" method="POST" class="flex-1 min-w-0"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="status" value="preparing"><button class="w-full rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-3 min-h-[44px]">🍳 Siapkan</button></form>';
            } else if (o.status === 'preparing') {
                btns += '<form action="/cashier/order/'+o.id+'/status" method="POST" class="flex-1 min-w-0"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="status" value="ready"><button class="w-full rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-3 min-h-[44px]">🍽️ Tandai Siap</button></form>';
            } else if (o.status === 'ready') {
                btns += '<form action="/cashier/order/'+o.id+'/status" method="POST" class="flex-1 min-w-0"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="status" value="completed"><button class="w-full rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-3 min-h-[44px]">✅ Selesai</button></form>';
            }

            html += '<div class="bg-white border border-stone-200 rounded-2xl p-5 mb-3">' +
                '<div class="flex justify-between items-start gap-3 mb-3 flex-wrap">' +
                '<div><div class="font-semibold text-stone-900">'+escapeHtml(o.order_number)+'</div>' +
                '<div class="text-sm text-stone-500 mt-0.5">'+(o.table==='TAKEAWAY'?'🛍️ Take Away':'🪑 Meja '+o.table)+(o.customer_name ? ' · '+escapeHtml(o.customer_name) : '')+'</div></div>' +
                '<div class="flex gap-1.5 flex-wrap">' +
                '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium '+badgeClass('status',o.status)+'">'+statusLabel(o.status,o.payment_status,o.table)+'</span>' +
                '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium '+badgeClass('payment',o.payment_status)+'">'+paymentLabel(o.payment_status)+'</span>' +
                (o.payment_status!=='unpaid' ? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-stone-700">'+methodLabel(o.payment_method)+'</span>' : '') +
                '</div></div>' +
                '<div class="mb-3 space-y-1.5">'+itemsHtml+'</div>' +
                '<div class="flex justify-between py-2 border-t border-stone-200 mb-4"><div><span class="font-medium text-stone-500 text-sm">Total</span>'+(o.unique_code>0?'<div class="text-[10px] text-amber-700">Fee: '+formatRp(o.unique_code)+'</div>':'')+'</div><span class="font-semibold text-stone-900 tabular-nums">'+formatRp(o.total+o.unique_code)+'</span></div>' +
                '<div class="flex gap-2 flex-wrap">'+btns+(o.payment_status==='paid'?'<button onclick="printReceipt('+o.id+', this)" class="inline-flex items-center justify-center gap-1 rounded-full border border-stone-200 text-stone-600 hover:bg-stone-50 text-xs font-medium px-3 py-2.5 min-h-[44px] transition-colors"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg> Struk</button><button onclick="printThermalReceipt('+o.id+', this)" class="inline-flex items-center justify-center gap-1 rounded-full border border-stone-200 text-stone-600 hover:bg-stone-50 text-xs font-medium px-3 py-2.5 min-h-[44px] transition-colors"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg> Thermal</button>':'')+
                '</div></div>';
        });
        container.innerHTML = html;
    } catch(e) {}
}

let billItemsMap = {};
let currentBillId = null, currentTotal = 0, currentModalFee = 0;

function openBayarModal(id, net, fee) {
    currentBillId = id;
    currentModalFee = fee;
    currentTotal = net + (fee > 0 ? fee : 0);
    document.getElementById('modalItems').innerHTML = billItemsMap[id] || '';
    document.getElementById('modalNet').textContent = 'Rp ' + net.toLocaleString('id-ID');
    if (fee > 0) {
        document.getElementById('modalFee').textContent = 'Rp ' + fee.toLocaleString('id-ID');
        document.getElementById('modalFeeRow').style.display = '';
    } else {
        document.getElementById('modalFeeRow').style.display = 'none';
    }
    document.getElementById('modalTotal').textContent = 'Rp ' + currentTotal.toLocaleString('id-ID');
    document.getElementById('modalBayar').value = '';
    document.getElementById('kembalianInfo').style.display = 'none';
    document.getElementById('bayarForm').action = '/cashier/order/' + id + '/bayar';
    document.getElementById('bayarModal').style.display = 'flex';
    setPayMethod('cash');
    setTimeout(() => document.getElementById('modalBayar').focus(), 100);
}

function setPayMethod(method) {
    document.getElementById('bayarPayMethod').value = method;
    const lCash = document.getElementById('labelCash');
    const lQris = document.getElementById('labelQris');
    const cashSection = document.getElementById('cashSection');
    const btn = document.getElementById('btnBayar');
    const info = document.getElementById('kembalianInfo');
    const qrisNote = document.getElementById('modalQrisNote');
    const feeRow = document.getElementById('modalFeeRow');
    const activeClass = 'flex-1 flex items-center gap-2 px-4 py-3 rounded-xl border-2 border-stone-900 bg-stone-900 text-white cursor-pointer transition-colors min-h-[48px]';
    const inactiveClass = 'flex-1 flex items-center gap-2 px-4 py-3 rounded-xl border-2 border-stone-200 cursor-pointer transition-colors min-h-[48px]';
    if (method === 'qris') {
        lQris.className = activeClass;
        lCash.className = inactiveClass;
        cashSection.style.display = 'none';
        info.style.display = 'none';
        feeRow.style.display = 'none';
        qrisNote.style.display = currentModalFee > 0 ? 'none' : '';
        btn.disabled = false;
        btn.textContent = 'Bayar QRIS';
        btn.className = 'w-full rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-3 min-h-[48px] transition-colors cursor-pointer';
    } else {
        lCash.className = activeClass;
        lQris.className = inactiveClass;
        cashSection.style.display = '';
        qrisNote.style.display = 'none';
        if (currentModalFee > 0) feeRow.style.display = '';
        btn.disabled = true;
        btn.textContent = 'Bayar';
        btn.className = 'w-full rounded-full bg-stone-300 text-stone-500 cursor-not-allowed text-sm font-medium px-5 py-3 min-h-[48px] transition-colors';
        hitungKembalian();
    }
}

function closeBayarModal() {
    document.getElementById('bayarModal').style.display = 'none';
}

function hitungKembalian() {
    if (document.getElementById('bayarPayMethod').value === 'qris') return;
    const bayar = parseInt(document.getElementById('modalBayar').value) || 0;
    const kembali = bayar - currentTotal;
    const info = document.getElementById('kembalianInfo');
    const btn = document.getElementById('btnBayar');
    if (bayar >= currentTotal && currentTotal > 0) {
        info.style.display = 'block';
        document.getElementById('modalKembalian').textContent = 'Rp ' + kembali.toLocaleString('id-ID');
        btn.disabled = false;
        btn.textContent = 'Bayar';
        btn.className = 'w-full rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-3 min-h-[48px] transition-colors cursor-pointer';
    } else {
        info.style.display = 'none';
        btn.disabled = true;
        btn.textContent = 'Bayar';
        btn.className = 'w-full rounded-full bg-stone-300 text-stone-500 cursor-not-allowed text-sm font-medium px-5 py-3 min-h-[48px] transition-colors';
    }
}

document.getElementById('bayarModal').addEventListener('click', function(e) {
    if (e.target === this) closeBayarModal();
});

function escapeHtml(s) { if(!s)return''; return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

function printReceipt(orderId, btn) {
    // Spinner di tombol Struk selama iframe struk dimuat (~1 detik) supaya kasir
    // tahu klik terdaftar.
    var prev = null;
    if (btn) {
        prev = btn.innerHTML;
        btn.style.minWidth = btn.offsetWidth + 'px';
        btn.style.opacity = '0.7';
        btn.disabled = true;
        btn.innerHTML = '<span class="btn-spinner"></span>';
    }
    function doneBtn() { if (btn && prev !== null) { btn.disabled = false; btn.style.opacity = ''; btn.innerHTML = prev; prev = null; } }

    // Cetak via iframe tersembunyi yang memuat halaman struk standalone (URL
    // lengkap + CSS sendiri). Tetap di halaman ini (tanpa tab baru), dan tidak
    // perlu isolasi DOM dashboard yang tidak andal di Android.
    var old = document.getElementById('rcptFrame');
    if (old) old.remove();
    var f = document.createElement('iframe');
    f.id = 'rcptFrame';
    f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
    f.onload = function () {
        setTimeout(function () {
            try { f.contentWindow.focus(); f.contentWindow.print(); } catch (e) {}
            doneBtn();
        }, 300);
    };
    f.src = '/cashier/orders/' + orderId + '/receipt?bare=1';
    document.body.appendChild(f);
    setTimeout(doneBtn, 6000); // jaring pengaman kalau onload tak pernah jalan
}

function printThermalReceipt(orderId, btn) {
    var prev = null;
    if (btn) {
        prev = btn.innerHTML;
        btn.style.minWidth = btn.offsetWidth + 'px';
        btn.style.opacity = '0.7';
        btn.disabled = true;
        btn.innerHTML = '<span class="btn-spinner"></span>';
    }
    function doneBtn() { if (btn && prev !== null) { btn.disabled = false; btn.style.opacity = ''; btn.innerHTML = prev; prev = null; } }

    var old = document.getElementById('thermalFrame');
    if (old) old.remove();
    var f = document.createElement('iframe');
    f.id = 'thermalFrame';
    f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
    f.onload = function () {
        setTimeout(function () {
            try { f.contentWindow.focus(); f.contentWindow.print(); } catch (e) {}
            doneBtn();
        }, 300);
    };
    f.src = '/order/' + orderId + '/thermal-receipt';
    document.body.appendChild(f);
    setTimeout(doneBtn, 6000);
}

async function toggleServed(itemId, el) {
    try {
        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        await fetch('/cashier/order-item/'+itemId+'/served', { method: 'POST', body: formData });
        const name = el.querySelector('.font-medium');
        const qty = el.querySelector('.text-stone-400');
        const done = name.style.textDecoration === 'line-through';
        if (done) {
            name.style.textDecoration = ''; name.style.opacity = '';
            if(qty){qty.style.textDecoration = ''; qty.style.opacity = '';}
        } else {
            name.style.textDecoration = 'line-through'; name.style.opacity = '0.5';
            if(qty){qty.style.textDecoration = 'line-through'; qty.style.opacity = '0.5';}
        }
    } catch(e) {}
}

setInterval(poll, 5000);
poll();

// Mark item served (click on item row)
document.getElementById('ordersContainer').addEventListener('click', function(e) {
    const form = e.target.closest('.served-form');
    if (form) {
        e.preventDefault();
        fetch(form.action, { method: 'POST', body: new FormData(form) }).then(() => poll());
    }
});

// Tampilkan spinner di tombol yang diklik supaya kasir tahu klik terdaftar.
// Setelah poll() me-render ulang kartu, tombol otomatis tergantikan (spinner hilang).
function btnLoading(btn) {
    if (!btn) return;
    btn.style.minWidth = btn.offsetWidth + 'px';
    btn.style.opacity = '0.85';
    btn.disabled = true;
    btn.innerHTML = '<span class="btn-spinner"></span>';
}

// All other buttons (status, verify, cancel, delete) - AJAX to avoid scroll reset
document.getElementById('ordersContainer').addEventListener('submit', function(e) {
    const form = e.target;
    if (form.classList.contains('served-form')) return;
    if (e.defaultPrevented) return; // user clicked Cancel in confirm()
    e.preventDefault();
    btnLoading(form.querySelector('button[type="submit"], button:not([type])'));
    fetch(form.action, { method: 'POST', body: new FormData(form) })
        .then(() => poll())
        .catch(() => poll());
});

// Tombol Bayar di modal (form submit biasa -> reload): tampilkan spinner juga
document.getElementById('bayarForm').addEventListener('submit', function() {
    btnLoading(document.getElementById('btnBayar'));
});
</script>
@endpush

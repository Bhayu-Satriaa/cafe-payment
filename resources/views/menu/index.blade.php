@extends('layouts.app')

@section('title', ($owner->restaurant_name ?? 'Cafe Santuy') . ' - ' . ($table->code === 'TAKEAWAY' ? 'Menu' : 'Meja '.$table->code))

@push('styles')
@php
$mTheme = $owner?->theme_color ?? '#b45309';
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $mTheme)) $mTheme = '#b45309';
[$mR, $mG, $mB] = array_map(fn($x) => hexdec($x), str_split(ltrim($mTheme, '#'), 2));
@endphp
<style>
:root { --mt:{{ $mTheme }}; --mt-r:{{ $mR }}; --mt-g:{{ $mG }}; --mt-b:{{ $mB }}; }
.menu-pill:hover { border-color:var(--mt); color:var(--mt); background-color:rgba(var(--mt-r),var(--mt-g),var(--mt-b),.06); }
.menu-card-hover:hover { border-color:var(--mt); box-shadow:0 4px 16px rgba(var(--mt-r),var(--mt-g),var(--mt-b),.15); }
.menu-card-hover:hover .menu-add-btn { background-color:var(--mt); }
.cart-pill-btn { background-color:var(--mt); }
.cart-pill-btn:hover { filter:brightness(.88); }
.theme-sel-btn { border-color:var(--mt); background-color:var(--mt); color:#fff; }
.theme-chk-btn { border-color:#1c1917; background-color:#1c1917; color:#fff; }
.pay-radio:has(input:checked) { border-color:var(--mt); background-color:rgba(var(--mt-r),var(--mt-g),var(--mt-b),.07); }
.confirm-btn { background-color:var(--mt); }
.confirm-btn:hover { filter:brightness(.88); }
</style>
@endpush

@section('content')
@php
$cafeName = $owner->restaurant_name ?? 'Cafe Santuy';
$cafeLogoUrl = $owner && $owner->cafe_logo ? Storage::url($owner->cafe_logo) : null;
$tableLabel = $table->code === 'TAKEAWAY' ? 'Take Away' : 'Meja '.$table->code;
@endphp

<main class="min-h-screen bg-stone-50">

    {{-- Hero Header --}}
    <header class="bg-white/95 backdrop-blur-sm border-b border-stone-200 sticky top-0 z-20">
        <div class="max-w-2xl mx-auto px-5 py-4 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-3 hover:opacity-90 transition">
                @if($cafeLogoUrl)
                <img src="{{ $cafeLogoUrl }}" alt="{{ $cafeName }}" class="w-9 h-9 rounded-full object-cover border border-stone-200">
                @else
                <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-sm font-bold" style="background-color:var(--mt)">
                    {{ strtoupper(substr($cafeName, 0, 1)) }}
                </div>
                @endif
                <div>
                    <div class="font-semibold text-stone-900 leading-tight">{{ $cafeName }}</div>
                    <div class="text-xs text-stone-400">{{ $tableLabel }}</div>
                </div>
            </a>
            <a href="{{ route('order.history') }}" class="text-xs text-stone-500 hover:text-stone-900 transition border border-stone-200/70 px-3 py-1.5 rounded-lg">
                Riwayat Pesanan
            </a>
        </div>
    </header>

    @if(session('error'))
    <div class="max-w-2xl mx-auto px-5 pt-4">
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    </div>
    @endif

    {{-- Category pills --}}
    @if($menus->count() > 1)
    <div class="sticky top-[69px] z-10 bg-white/95 backdrop-blur-sm border-b border-stone-100">
        <div class="max-w-2xl mx-auto px-5 py-3 flex gap-2 overflow-x-auto scrollbar-hide">
            @foreach($menus as $catName => $items)
            <button onclick="scrollToSection('cat-{{ $loop->index }}')" class="shrink-0 px-4 py-1.5 rounded-lg border border-stone-200/70 text-sm font-medium text-stone-700 transition menu-pill">
                {{ $catName }}
            </button>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Menu sections --}}
    <div class="max-w-2xl mx-auto px-5 pb-40 pt-6 space-y-10">
        @foreach($menus as $category => $items)
        <section id="cat-{{ $loop->index }}">
            <h2 class="text-lg font-semibold text-stone-900 mb-4">{{ $category }}</h2>
            <div class="grid grid-cols-2 gap-3">
                @foreach($items as $menu)
                @php $ma = $menu->addons; @endphp
                @if($menu->is_available)
                <article class="bg-white border border-stone-200/70 rounded-lg overflow-hidden flex flex-col group menu-card-hover transition-all duration-200 cursor-pointer" onclick="addToCart({{ $menu->id }})">
                @else
                <article class="bg-white border border-stone-200/70 rounded-lg overflow-hidden flex flex-col opacity-60 cursor-not-allowed">
                @endif
                    {{-- Image --}}
                    <div class="relative w-full overflow-hidden" style="padding-top:75%">
                        @if($menu->image)
                        <img src="{{ Storage::url($menu->image) }}" alt="{{ $menu->name }}" class="absolute inset-0 w-full h-full object-cover {{ $menu->is_available ? 'group-hover:scale-105 transition-transform duration-300' : 'grayscale' }}">
                        @else
                        <div class="absolute inset-0 flex flex-col items-center justify-center bg-gradient-to-br from-stone-100 to-stone-200">
                            <span class="text-4xl mb-1 opacity-40">{{ $menu->category === 'drinks' ? '☕' : '🍔' }}</span>
                        </div>
                        @endif
                        @unless($menu->is_available)
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="bg-stone-900/80 text-white text-xs font-semibold px-3 py-1 rounded-lg tracking-wide">Sold Out</span>
                        </div>
                        @endunless
                    </div>
                    {{-- Info --}}
                    <div class="p-3 flex flex-col flex-1">
                        <h3 class="font-semibold text-sm leading-snug mb-1 {{ $menu->is_available ? 'text-stone-900' : 'text-stone-400' }}">{{ $menu->name }}</h3>
                        @if($menu->description)
                        <p class="text-xs text-stone-400 leading-relaxed mb-2 line-clamp-2">{{ $menu->description }}</p>
                        @endif
                        @if($ma->count() && $menu->is_available)
                        <div class="flex flex-wrap gap-1 mb-2">
                            @foreach($ma->take(2) as $a)
                            <span class="text-[10px] text-amber-800 bg-amber-50 border border-amber-200/70 px-1.5 py-0.5 rounded-md">+{{ $a->name }}</span>
                            @endforeach
                            @if($ma->count() > 2)
                            <span class="text-[10px] text-stone-400">+{{ $ma->count() - 2 }} lagi</span>
                            @endif
                        </div>
                        @endif
                        <div class="flex items-center justify-between mt-auto gap-2 pt-3 border-t border-stone-100">
                            <span class="font-bold text-sm tabular-nums leading-none {{ $menu->is_available ? 'text-stone-900' : 'text-stone-400' }}">Rp{{ number_format($menu->price, 0, ',', '.') }}</span>
                            @if($menu->is_available)
                            <span class="menu-add-btn w-9 h-9 rounded-lg bg-stone-900 text-white flex items-center justify-center text-lg font-bold transition-colors shrink-0 leading-none">+</span>
                            @else
                            <span class="w-9 h-9 rounded-lg bg-stone-200 text-stone-400 flex items-center justify-center text-lg font-bold shrink-0 leading-none">+</span>
                            @endif
                        </div>
                    </div>
                </article>
                @endforeach
            </div>
        </section>
        @endforeach
    </div>

    {{-- Sold Out Toast --}}
    <div id="soldOutToast" class="fixed top-4 left-4 right-4 max-w-lg mx-auto z-[100] hidden">
        <div class="bg-red-600 text-white rounded-lg px-4 py-3 flex items-start gap-3 shadow-xl">
            <span class="text-lg shrink-0 mt-0.5">🚫</span>
            <p id="soldOutToastMsg" class="text-sm flex-1 leading-snug"></p>
            <button type="button" onclick="dismissToast()" class="text-white/70 hover:text-white text-lg shrink-0 leading-none">✕</button>
        </div>
    </div>

    @if(session('sold_out_items'))
    <div id="serverSoldOutToast" class="fixed top-4 left-4 right-4 max-w-lg mx-auto z-[100]">
        <div class="bg-red-600 text-white rounded-lg px-4 py-3 flex items-start gap-3 shadow-xl">
            <span class="text-lg shrink-0 mt-0.5">🚫</span>
            <div class="flex-1">
                <p class="text-sm font-semibold mb-0.5">Pesanan gagal, menu sudah habis:</p>
                <p class="text-sm opacity-90">{{ implode(', ', session('sold_out_items')) }}</p>
                <p class="text-xs opacity-75 mt-1">Item tersebut sudah dihapus dari keranjang.</p>
            </div>
            <button type="button" onclick="document.getElementById('serverSoldOutToast').remove()" class="text-white/70 hover:text-white text-lg shrink-0 leading-none">✕</button>
        </div>
    </div>
    @endif

    {{-- Floating Cart Pill --}}
    <div id="cartPill" class="fixed bottom-5 left-4 right-4 max-w-lg mx-auto z-50 cart-pill-btn text-white rounded-lg px-5 py-3.5 flex items-center justify-between cursor-pointer active:scale-[0.98] transition-all shadow-xl hidden" onclick="toggleCart()">
        <div class="flex items-center gap-2.5">
            <div class="relative">
                <span class="text-lg">🛒</span>
                <span id="cartBadge" class="absolute -top-1.5 -right-2 w-4 h-4 bg-amber-500 text-white rounded-full text-[10px] font-bold flex items-center justify-center leading-none">0</span>
            </div>
            <span id="pillText" class="font-medium text-sm text-white/80">0 item</span>
        </div>
        <div class="flex items-center gap-3">
            <span id="pillTotal" class="font-semibold tabular-nums">Rp0</span>
            <span id="pillArrow" class="text-xs text-white/50 transition-transform">▲</span>
        </div>
    </div>

    {{-- Cart Overlay --}}
    <div id="cartOverlay" class="fixed inset-0 bg-stone-900/40 z-50 backdrop-blur-sm hidden" onclick="toggleCart()"></div>

    {{-- Cart Sheet --}}
    <div id="cartSheet" class="fixed bottom-0 left-0 right-0 max-h-[92vh] z-50 bg-white rounded-t-3xl shadow-2xl hidden flex flex-col">
        {{-- Handle - sticky --}}
        <div class="bg-white border-b border-stone-100 shrink-0">
            <div class="pt-3 pb-2 cursor-pointer" onclick="toggleCart()">
                <div class="w-10 h-1 bg-stone-200 rounded-full mx-auto"></div>
            </div>
            <div class="relative flex items-center justify-center py-3 px-4">
                <h2 class="font-semibold text-stone-900 text-base">Pesananku</h2>
                <button type="button" onclick="toggleCart()" aria-label="Tutup"
                    class="absolute right-4 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center rounded-full bg-stone-100 text-stone-500 hover:bg-stone-200 active:scale-95 transition">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>
        {{-- Single scrollable area --}}
        <div class="flex-1 overflow-y-auto">
            <form id="orderForm" action="{{ route('order.store', $table->code) }}" method="POST">
                @csrf
                {{-- Cart items --}}
                <div id="cartItems" class="px-5 py-4 space-y-3"></div>

                {{-- Divider + form fields --}}
                <div class="px-5 pb-8 pt-4 border-t border-stone-200 space-y-4">
                    <div class="flex justify-between items-center">
                        <span class="font-semibold text-stone-900">Total</span>
                        <span id="totalAmount" class="text-xl font-bold text-stone-900 tabular-nums">Rp0</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs font-medium text-stone-500 uppercase tracking-wider block mb-1.5">Nama <span class="text-red-500">*</span></label>
                            <input type="text" name="customer_name" id="inputName" required maxlength="100"
                                class="w-full border border-stone-200/70 rounded-lg px-3 py-2.5 text-sm outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900"
                                placeholder="Nama kamu">
                            <p id="errorName" class="text-xs text-red-500 mt-1 hidden">Nama wajib diisi.</p>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-stone-500 uppercase tracking-wider block mb-1.5">No. HP <span class="text-red-500">*</span></label>
                            <input type="tel" name="customer_phone" id="inputPhone" required maxlength="15"
                                class="w-full border border-stone-200/70 rounded-lg px-3 py-2.5 text-sm outline-none focus:border-stone-900 focus:ring-1 focus:ring-stone-900"
                                placeholder="08xxxxxxxxxx">
                            <p id="errorPhone" class="text-xs text-red-500 mt-1 hidden">Format tidak valid.</p>
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-medium text-stone-500 uppercase tracking-wider block mb-1.5">Catatan</label>
                        <textarea name="notes" class="w-full border border-stone-200/70 rounded-lg px-3 py-2.5 text-sm outline-none focus:border-stone-900 resize-none" rows="2" placeholder="Catatan tambahan..."></textarea>
                    </div>

                    <div>
                        <label class="text-xs font-medium text-stone-500 uppercase tracking-wider block mb-2">Metode Pembayaran</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="pay-radio flex items-center gap-2.5 px-3.5 py-3 rounded-lg border-2 border-stone-200/70 cursor-pointer hover:border-stone-400 transition">
                                <input type="radio" name="payment_method" value="qris" required style="accent-color:var(--mt)" onchange="enablePay()">
                                <div>
                                    <div class="font-semibold text-sm text-stone-900">QRIS</div>
                                    <div class="text-xs text-stone-500">Dari HP</div>
                                </div>
                            </label>
                            <label class="pay-radio flex items-center gap-2.5 px-3.5 py-3 rounded-lg border-2 border-stone-200/70 cursor-pointer hover:border-stone-400 transition">
                                <input type="radio" name="payment_method" value="cash" required style="accent-color:var(--mt)" onchange="enablePay()">
                                <div>
                                    <div class="font-semibold text-sm text-stone-900">Kasir</div>
                                    <div class="text-xs text-stone-500">Bayar tunai</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <button type="button" onclick="showConfirm()" disabled id="btnPesan"
                        class="w-full rounded-lg bg-stone-300 text-stone-500 py-3.5 text-sm font-semibold cursor-not-allowed transition">
                        Pesan Sekarang
                    </button>
                    <style>#btnPesan:not(:disabled){background-color:var(--mt);color:#fff;}#btnPesan:not(:disabled):hover{filter:brightness(.88);}</style>
                </div>
            </form>
        </div>
    </div>

    {{-- Confirm Modal --}}
    <div id="confirmModal" class="fixed inset-0 bg-stone-900/50 backdrop-blur-sm z-[60] hidden items-center justify-center p-4">
        <div class="bg-white rounded-lg border border-stone-200/70 p-6 w-full max-w-sm max-h-[80vh] overflow-y-auto shadow-2xl">
            <h3 class="font-semibold text-stone-900 text-center text-base mb-5">Konfirmasi Pesanan</h3>
            <div id="orderSummary" class="text-sm divide-y divide-stone-100"></div>
            @php
                $qrisTimeout = (int) ($owner?->qris_timeout ?? 30);
                $cashTimeout = (int) ($owner?->cash_timeout ?? 60);
            @endphp
            <div id="qrisNote" class="bg-amber-50 border border-amber-200 rounded-lg px-3 py-2.5 text-xs text-amber-800 hidden mt-3">
                @if($qrisTimeout > 0)
                    QRIS: pesanan batal otomatis jika tidak dibayar dalam {{ $qrisTimeout }} menit.
                @else
                    QRIS: selesaikan pembayaran lewat aplikasi.
                @endif
            </div>
            <div id="cashNote" class="bg-amber-50 border border-amber-200 rounded-lg px-3 py-2.5 text-xs text-amber-800 hidden mt-3">
                @if($cashTimeout > 0)
                    Kasir: tunjukkan pesanan ke kasir. Batal otomatis jika tidak dibayar dalam {{ $cashTimeout }} menit.
                @else
                    Kasir: silakan tunjukkan pesanan ke kasir setelah ini.
                @endif
            </div>
            <div class="flex gap-3 mt-5">
                <button onclick="hideConfirm()" class="flex-1 rounded-lg border border-stone-200 text-stone-700 py-3 text-sm font-semibold hover:bg-stone-50 transition">Batal</button>
                <button onclick="submitOrder()" class="confirm-btn flex-1 rounded-lg text-white py-3 text-sm font-semibold transition">Konfirmasi</button>
            </div>
        </div>
    </div>

</main>

<script>
window.MENU_DATA = {
@foreach($menus as $cat => $items)
@foreach($items as $m)
    {{ $m->id }}: {
        name: @json($m->name),
        price: {{ $m->price }},
        category: @json($cat),
        isAvailable: {{ $m->is_available ? 'true' : 'false' }},
        hasSugar: {{ $m->has_sugar_options ? 'true' : 'false' }},
        hasTemp: {{ $m->has_temperature_options ? 'true' : 'false' }},
        hasSizes: {{ $m->has_size_options ? 'true' : 'false' }},
        sizes: @json($m->sizes ?: []),
        flavors: @json($m->flavors ?: []),
        addons: [
            @foreach($m->addons as $g)
            { id: {{ $g->id }}, name: @json($g->name), price: {{ $g->price }} }@if(!$loop->last),@endif
            @endforeach
        ]
    },
@endforeach
@endforeach
};
</script>

<script>
(function(){
    const CART_KEY = 'cart_{{$table->code}}';
    const HISTORY_KEY = 'order_history_{{$table->code}}';
    const TABLE_CODE = '{{$table->code}}';
    const SUGAR_LABELS = { normal: 'Normal', less: 'Less', no_sugar: 'No Sugar' };
    const TEMP_LABELS = { cold: 'Es', hot: 'Panas' };

    let cart = [];
    let uid = 0;
    let cartOpen = false;

    function save() { localStorage.setItem(CART_KEY, JSON.stringify(cart)); }

    try {
        const saved = JSON.parse(localStorage.getItem(CART_KEY));
        if (Array.isArray(saved) && saved.length) {
            var removedNames = [];
            cart = saved.filter(function(i) {
                var m = window.MENU_DATA[i.menuId];
                if (!m) { removedNames.push('item tidak dikenal'); return false; }
                if (!m.isAvailable) { removedNames.push(m.name); return false; }
                return true;
            });
            if (removedNames.length) {
                save();
                showToast('Menu sudah habis dihapus dari keranjang: ' + removedNames.join(', '));
            }
            if (cart.length) {
                uid = Math.max(0, ...cart.map(function(i){ return i.uid || 0; })) + 1;
            }
        }
    } catch(e) {}

    function esc(s) {
        if (!s) return '';
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function getMenu(id) { return window.MENU_DATA[id]; }

    function showToast(msg) {
        var t = document.getElementById('soldOutToast');
        if (!t) return;
        document.getElementById('soldOutToastMsg').textContent = msg;
        t.classList.remove('hidden');
        setTimeout(function() { t.classList.add('hidden'); }, 6000);
    }

    window.dismissToast = function() { document.getElementById('soldOutToast').classList.add('hidden'); };

    window.addToCart = function(id) {
        const m = getMenu(id);
        if (!m) return;
        const defaultSize = m.hasSizes && m.sizes.length > 0 ? m.sizes[0].name : null;
        cart.push({
            uid: uid++, menuId: id, qty: 1,
            sugarLevel: m.hasSugar ? 'normal' : null,
            temperature: m.hasTemp ? 'cold' : null,
            size: defaultSize,
            flavor: (m.flavors && m.flavors.length > 0) ? m.flavors[0] : null,
            addons: [], itemNotes: ''
        });
        save();
        render();
    };

    window.removeItem = function(u) { cart = cart.filter(function(i){ return i.uid !== u; }); save(); render(); };

    window.qtyChange = function(u, delta) {
        var idx = cart.findIndex(function(i){ return i.uid === u; });
        if (idx === -1) return;
        cart[idx].qty += delta;
        if (cart[idx].qty <= 0) cart.splice(idx, 1);
        save(); render();
    };

    window.setField = function(u, key, val) {
        var idx = cart.findIndex(function(i){ return i.uid === u; });
        if (idx !== -1) { cart[idx][key] = val; }
        save(); render();
    };

    window.toggleAddon = function(u, addonId) {
        var idx = cart.findIndex(function(i){ return i.uid === u; });
        if (idx === -1) return;
        var ai = cart[idx].addons.indexOf(addonId);
        if (ai === -1) { cart[idx].addons.push(addonId); }
        else { cart[idx].addons.splice(ai, 1); }
        save(); render();
    };

    function getSizePriceDiff(m, sizeName) {
        if (!m.hasSizes || !sizeName || !m.sizes) return 0;
        for (var i = 0; i < m.sizes.length; i++) {
            if (m.sizes[i].name === sizeName) return m.sizes[i].price_diff || 0;
        }
        return 0;
    }

    function render() {
        var pill = document.getElementById('cartPill');
        var itemsDiv = document.getElementById('cartItems');
        var totalEl = document.getElementById('totalAmount');
        var badge = document.getElementById('cartBadge');

        if (!cart.length) {
            pill.classList.add('hidden');
            if (cartOpen) { cartOpen = false; document.getElementById('cartSheet').style.display = 'none'; document.getElementById('cartOverlay').classList.add('hidden'); document.getElementById('pillArrow').textContent = '▲'; }
            return;
        }

        pill.classList.remove('hidden');
        if (badge) { badge.textContent = cart.length; }

        var html = '';
        var total = 0;

        for (var i = 0; i < cart.length; i++) {
            var item = cart[i];
            var m = getMenu(item.menuId);
            if (!m) continue;

            var sizeDiff = getSizePriceDiff(m, item.size);
            var addonTotal = 0;
            for (var a = 0; a < item.addons.length; a++) {
                for (var b = 0; b < m.addons.length; b++) {
                    if (m.addons[b].id === item.addons[a]) { addonTotal += m.addons[b].price; break; }
                }
            }
            var subTotal = (m.price + sizeDiff + addonTotal) * item.qty;
            total += subTotal;

            html += '<div class="bg-white border border-stone-200 rounded-2xl p-4 space-y-3">';

            // Header row
            html += '<div class="flex justify-between items-start">';
            html += '<div class="flex-1 min-w-0"><div class="font-semibold text-stone-900 text-sm">' + esc(m.name) + '</div>';
            // Show selected options as chips
            var chips = [];
            if (item.size) chips.push(esc(item.size));
            if (item.temperature && m.hasTemp) chips.push(TEMP_LABELS[item.temperature] || item.temperature);
            if (item.sugarLevel && m.hasSugar && item.sugarLevel !== 'normal') chips.push(SUGAR_LABELS[item.sugarLevel] || item.sugarLevel);
            if (item.flavor) chips.push(esc(item.flavor));
            if (chips.length) html += '<div class="flex flex-wrap gap-1 mt-1">' + chips.map(c => '<span class="bg-stone-100 text-stone-600 text-[11px] px-2 py-0.5 rounded-full">'+c+'</span>').join('') + '</div>';
            html += '</div>';
            html += '<span class="font-bold text-stone-900 text-sm tabular-nums ml-3 shrink-0">Rp' + subTotal.toLocaleString('id-ID') + '</span>';
            html += '</div>';

            // Qty controls
            html += '<div class="flex items-center gap-2">';
            html += '<button type="button" onclick="qtyChange('+item.uid+',-1)" class="w-8 h-8 rounded-full border border-stone-200 bg-white font-semibold text-stone-700 flex items-center justify-center text-base hover:bg-stone-50">−</button>';
            html += '<span class="font-semibold text-stone-900 min-w-[20px] text-center tabular-nums">' + item.qty + '</span>';
            html += '<button type="button" onclick="qtyChange('+item.uid+',1)" class="w-8 h-8 rounded-full border border-stone-200 bg-white font-semibold text-stone-700 flex items-center justify-center text-base hover:bg-stone-50">+</button>';
            html += '<div class="flex-1"></div>';
            html += '<button type="button" onclick="removeItem('+item.uid+')" class="text-xs text-stone-400 hover:text-red-500 transition font-medium px-2 py-1">Hapus</button>';
            html += '</div>';

            // Size selector
            if (m.hasSizes && m.sizes && m.sizes.length > 0) {
                html += '<div><label class="text-[11px] font-medium text-stone-400 uppercase tracking-wider block mb-1.5">Ukuran</label><div class="flex gap-1.5 flex-wrap">';
                m.sizes.forEach(function(sz) {
                    var active = item.size === sz.name;
                    var extra = sz.price_diff > 0 ? ' +' + sz.price_diff.toLocaleString('id-ID') : '';
                    html += '<button type="button" onclick="setField('+item.uid+',\'size\',\''+esc(sz.name)+'\')" class="px-3 py-1.5 rounded-full text-xs font-medium border transition ';
                    html += active ? 'theme-sel-btn' : 'border-stone-200 text-stone-600 hover:border-stone-400';
                    html += '">' + esc(sz.name) + (extra ? '<span class="opacity-75">'+extra+'</span>' : '') + '</button>';
                });
                html += '</div></div>';
            }

            // Sugar level
            if (m.hasSugar) {
                html += '<div><label class="text-[11px] font-medium text-stone-400 uppercase tracking-wider block mb-1.5">Level Gula</label><div class="flex gap-1.5 flex-wrap">';
                ['normal','less','no_sugar'].forEach(function(sl) {
                    var active = item.sugarLevel === sl;
                    html += '<button type="button" onclick="setField('+item.uid+',\'sugarLevel\',\''+sl+'\')" class="px-3 py-1.5 rounded-full text-xs font-medium border transition ';
                    html += active ? 'theme-sel-btn' : 'border-stone-200 text-stone-600 hover:border-stone-400';
                    html += '">'+SUGAR_LABELS[sl]+'</button>';
                });
                html += '</div></div>';
            }

            // Temperature
            if (m.hasTemp) {
                html += '<div><label class="text-[11px] font-medium text-stone-400 uppercase tracking-wider block mb-1.5">Suhu</label><div class="flex gap-1.5">';
                [['cold','🧊 Es'],['hot','☕ Panas']].forEach(function(t) {
                    var active = item.temperature === t[0];
                    html += '<button type="button" onclick="setField('+item.uid+',\'temperature\',\''+t[0]+'\')" class="px-3 py-1.5 rounded-full text-xs font-medium border transition ';
                    html += active ? 'theme-sel-btn' : 'border-stone-200 text-stone-600 hover:border-stone-400';
                    html += '">'+t[1]+'</button>';
                });
                html += '</div></div>';
            }

            // Flavors
            if (m.flavors && m.flavors.length > 0) {
                html += '<div><label class="text-[11px] font-medium text-stone-400 uppercase tracking-wider block mb-1.5">Rasa</label><div class="flex gap-1.5 flex-wrap">';
                m.flavors.forEach(function(f) {
                    var active = item.flavor === f;
                    html += '<button type="button" onclick="setField('+item.uid+',\'flavor\',\''+esc(f)+'\')" class="px-3 py-1.5 rounded-full text-xs font-medium border transition ';
                    html += active ? 'theme-sel-btn' : 'border-stone-200 text-stone-600 hover:border-stone-400';
                    html += '">'+esc(f)+'</button>';
                });
                html += '</div></div>';
            }

            // Add-ons
            if (m.addons.length) {
                html += '<div><label class="text-[11px] font-medium text-stone-400 uppercase tracking-wider block mb-1.5">Tambahan</label><div class="flex flex-wrap gap-1.5">';
                m.addons.forEach(function(a) {
                    var checked = item.addons.indexOf(a.id) !== -1;
                    html += '<button type="button" onclick="toggleAddon('+item.uid+','+a.id+')" class="px-3 py-1.5 rounded-full text-xs font-medium border transition ';
                    html += checked ? 'theme-sel-btn' : 'border-stone-200 text-stone-600 hover:border-stone-400';
                    html += '">' + (checked ? '✓ ' : '+ ') + esc(a.name) + ' <span class="opacity-60">' + a.price.toLocaleString('id-ID') + '</span></button>';
                });
                html += '</div></div>';
            }

            // Item notes
            html += '<input type="text" placeholder="Catatan item (opsional)" value="'+esc(item.itemNotes)+'" onchange="setField('+item.uid+',\'itemNotes\',this.value)" class="w-full text-xs border border-stone-200 rounded-xl px-3 py-2 bg-white outline-none focus:border-stone-900">';

            html += '</div>';
            itemsDiv.innerHTML += html;
        }

        itemsDiv.innerHTML = html;
        totalEl.textContent = 'Rp' + total.toLocaleString('id-ID');
        document.getElementById('pillText').textContent = cart.length + ' item';
        document.getElementById('pillTotal').textContent = 'Rp' + total.toLocaleString('id-ID');
        if (badge) badge.textContent = cart.length;
    }

    window.toggleCart = function() {
        cartOpen = !cartOpen;
        var sheet = document.getElementById('cartSheet');
        var overlay = document.getElementById('cartOverlay');
        sheet.style.display = cartOpen ? 'flex' : 'none';
        overlay.classList.toggle('hidden', !cartOpen);
        document.getElementById('pillArrow').textContent = cartOpen ? '▼' : '▲';
    };

    var PHONE_RE = /^(\+62|62|0)8[0-9]{7,12}$/;
    var savedName = localStorage.getItem('customer_name') || '';
    var savedPhone = localStorage.getItem('customer_phone') || '';
    if (savedPhone && !PHONE_RE.test(savedPhone)) { localStorage.removeItem('customer_phone'); savedPhone = ''; }
    if (savedName && !savedName.trim()) { localStorage.removeItem('customer_name'); savedName = ''; }

    var nameInput = document.getElementById('inputName');
    var phoneInput = document.getElementById('inputPhone');
    if (nameInput && savedName) nameInput.value = savedName;
    if (phoneInput && savedPhone) phoneInput.value = savedPhone;

    window.enablePay = function() {
        var btn = document.getElementById('btnPesan');
        btn.disabled = false;
        btn.className = 'w-full rounded-full py-3.5 text-sm font-semibold transition cursor-pointer';
    };

    window.showConfirm = function() {
        var nameEl = document.getElementById('inputName');
        var phoneEl = document.getElementById('inputPhone');
        var errName = document.getElementById('errorName');
        var errPhone = document.getElementById('errorPhone');
        var valid = true;

        if (!nameEl.value.trim()) {
            nameEl.classList.add('border-red-400'); errName.classList.remove('hidden');
            nameEl.focus(); valid = false;
        } else { nameEl.classList.remove('border-red-400'); errName.classList.add('hidden'); }

        if (!PHONE_RE.test(phoneEl.value.trim())) {
            phoneEl.classList.add('border-red-400'); errPhone.classList.remove('hidden');
            if (valid) phoneEl.focus(); valid = false;
        } else { phoneEl.classList.remove('border-red-400'); errPhone.classList.add('hidden'); }

        if (!valid) return;

        // Check for sold-out items (race condition: menu went sold out after page load but server flash handles it)
        var soldOut = cart.filter(function(i) {
            var m = getMenu(i.menuId);
            return !m || !m.isAvailable;
        });
        if (soldOut.length) {
            var names = soldOut.map(function(i) { var m = getMenu(i.menuId); return m ? m.name : 'item'; });
            cart = cart.filter(function(i) { var m = getMenu(i.menuId); return m && m.isAvailable; });
            save(); render();
            showToast('Menu sudah habis dihapus: ' + names.join(', '));
            return;
        }

        var summary = document.getElementById('orderSummary');
        var total = 0;
        var html = '';

        for (var i = 0; i < cart.length; i++) {
            var item = cart[i];
            var m = getMenu(item.menuId);
            if (!m) continue;

            var sizeDiff = getSizePriceDiff(m, item.size);
            var addonTotal = 0;
            var addonNames = [];
            for (var a = 0; a < item.addons.length; a++) {
                for (var b = 0; b < m.addons.length; b++) {
                    if (m.addons[b].id === item.addons[a]) { addonTotal += m.addons[b].price; addonNames.push(m.addons[b].name); break; }
                }
            }
            var subTotal = (m.price + sizeDiff + addonTotal) * item.qty;
            total += subTotal;

            html += '<div class="py-3 last:border-0">';
            html += '<div class="flex justify-between items-start">';
            html += '<span class="font-medium text-stone-900">' + item.qty + '× ' + esc(m.name) + '</span>';
            html += '<span class="font-semibold text-stone-900 tabular-nums ml-4 shrink-0">Rp' + subTotal.toLocaleString('id-ID') + '</span>';
            html += '</div>';

            // chips for size, temp, sugar, flavor in modal
            var chips = [];
            if (item.size) chips.push(esc(item.size));
            if (item.temperature && m.hasTemp) chips.push(TEMP_LABELS[item.temperature] || item.temperature);
            if (item.sugarLevel && m.hasSugar) chips.push('Gula ' + (SUGAR_LABELS[item.sugarLevel] || item.sugarLevel));
            if (item.flavor) chips.push(esc(item.flavor));
            if (chips.length) html += '<div class="flex flex-wrap gap-1 mt-1 ml-3">' + chips.map(c => '<span class="bg-stone-100 text-stone-600 text-[10px] px-2 py-0.5 rounded-full">'+c+'</span>').join('') + '</div>';

            if (addonNames.length) {
                html += '<div class="mt-1.5 ml-3 space-y-0.5">';
                for (var d = 0; d < addonNames.length; d++) {
                    var ap = 0;
                    for (var e = 0; e < m.addons.length; e++) {
                        if (m.addons[e].name === addonNames[d]) { ap = m.addons[e].price; break; }
                    }
                    html += '<div class="flex justify-between text-xs text-stone-500">';
                    html += '<span>+ ' + esc(addonNames[d]) + ' ×' + item.qty + '</span>';
                    html += '<span class="tabular-nums">Rp' + (ap * item.qty).toLocaleString('id-ID') + '</span>';
                    html += '</div>';
                }
                html += '</div>';
            }
            html += '</div>';
        }

        html += '<div class="flex justify-between items-center pt-4 font-semibold border-t border-stone-900 mt-2">';
        html += '<span>Total</span><span class="text-lg tabular-nums">Rp' + total.toLocaleString('id-ID') + '</span>';
        html += '</div>';
        summary.innerHTML = html;

        var pm = document.querySelector('input[name="payment_method"]:checked');
        if (pm) {
            document.getElementById('qrisNote').style.display = pm.value === 'qris' ? 'block' : 'none';
            document.getElementById('cashNote').style.display = pm.value === 'cash' ? 'block' : 'none';
        }
        document.getElementById('confirmModal').style.display = 'flex';
    };

    window.hideConfirm = function() { document.getElementById('confirmModal').style.display = 'none'; };

    window.submitOrder = function() {
        var form = document.getElementById('orderForm');
        var n = document.getElementById('inputName');
        var p = document.getElementById('inputPhone');
        if (n && n.value) localStorage.setItem('customer_name', n.value);
        if (p && p.value) localStorage.setItem('customer_phone', p.value);

        form.querySelectorAll('.cart-hidden-input').forEach(function(el){ el.remove(); });

        for (var i = 0; i < cart.length; i++) {
            var item = cart[i];
            var fields = [
                ['menu_id', item.menuId],
                ['quantity', item.qty],
                ['sugar_level', item.sugarLevel || ''],
                ['temperature', item.temperature || ''],
                ['size', item.size || ''],
                ['item_notes', item.itemNotes]
            ];
            for (var f = 0; f < fields.length; f++) {
                var inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'items[' + i + '][' + fields[f][0] + ']';
                inp.value = fields[f][1];
                inp.className = 'cart-hidden-input';
                form.appendChild(inp);
            }
            for (var j = 0; j < item.addons.length; j++) {
                var inp2 = document.createElement('input');
                inp2.type = 'hidden';
                inp2.name = 'items[' + i + '][addons][]';
                inp2.value = item.addons[j];
                inp2.className = 'cart-hidden-input';
                form.appendChild(inp2);
            }
        }
        cart = []; save();
        form.submit();
    };

    render();

    // Category scroll
    window.scrollToSection = function(id) {
        var el = document.getElementById(id);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    // 5s polling for new orders
    (function(){
        var latestId = null;
        setInterval(function(){
            fetch('/api/table/' + TABLE_CODE + '/orders')
                .then(function(r){ return r.json(); })
                .then(function(d){ latestId = d.latest_id; })
                .catch(function(){});
        }, 5000);
    })();

})();
</script>
@endsection

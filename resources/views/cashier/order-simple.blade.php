@php $activeMenu = 'order'; @endphp
@extends('layouts.admin')

@section('title', 'Order - Kasir')
@section('header', 'Order')
@section('subtitle', 'Pesan untuk dibawa pulang')

@php
$menus = $menus ?? collect();
@endphp

@section('content')
<div class="pb-32">
    <div class="mb-4">
        <p class="text-sm text-stone-500">🛍️ Isi nama, pilih menu, bayar</p>
    </div>

    <form id="orderForm" action="{{ route('cashier.order.store.simple') }}" method="POST">
    @csrf
    <div class="bg-white border border-stone-200 rounded-2xl p-5 mb-4">
        <div>
            <label for="customerName" class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama Pelanggan</label>
            <input type="text" id="customerName" name="customer_name" required placeholder="Nama pelanggan..." class="w-full max-w-md border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
        </div>
    </div>

    @foreach($menus as $category => $items)
    <div class="mb-5">
        <h3 class="text-sm font-medium text-stone-500 uppercase tracking-wider mb-3">{{ $category }}</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-4 xl:grid-cols-5 gap-3">
            @foreach($items as $menu)
            @php $menuAddons = $menu->addons ?? collect(); @endphp
            <div class="bg-white border border-stone-200 rounded-2xl overflow-hidden hover:border-stone-400 transition-colors flex flex-col group">
                {{-- Image --}}
                <div class="relative w-full overflow-hidden" style="padding-top:66.67%">
                    @if($menu->image)
                    <img src="{{ Storage::url($menu->image) }}" alt="{{ $menu->name }}" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                    @else
                    <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-stone-100 to-stone-200">
                        <span class="text-3xl opacity-30">{{ $category === 'drinks' ? '☕' : '🍔' }}</span>
                    </div>
                    @endif
                </div>
                <div class="p-3 flex flex-col flex-1 gap-1">
                    <div class="font-semibold text-stone-900 text-sm leading-snug">{{ $menu->name }}</div>
                    <div class="font-medium theme-link text-xs tabular-nums">Rp {{ number_format($menu->price, 0, ',', '.') }}</div>
                    @if($menu->description)
                    <div class="text-xs text-stone-400 line-clamp-1">{{ $menu->description }}</div>
                    @endif
                    @if($menuAddons->count() || $menu->has_size_options)
                    <div class="flex flex-wrap gap-1 pb-1">
                        @if($menu->has_size_options)
                        <span class="text-[10px] bg-stone-100 px-1.5 py-0.5 rounded-full text-stone-500">Pilih ukuran</span>
                        @endif
                        @foreach($menuAddons->take(2) as $addon)
                        <span class="text-[10px] bg-stone-50 border border-stone-200 px-1.5 py-0.5 rounded-full text-stone-600">+{{ $addon->name }}</span>
                        @endforeach
                        @if($menuAddons->count() > 2)
                        <span class="text-[10px] text-stone-400">+{{ $menuAddons->count() - 2 }}</span>
                        @endif
                    </div>
                    @endif
                    <button type="button" onclick="addToCart({{ $menu->id }})" class="mt-auto w-full rounded-xl theme-btn text-white text-sm font-semibold py-2.5 min-h-[40px] transition-colors">
                        + Tambah
                    </button>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endforeach
    </form>
</div>

{{-- Floating cart button — selalu terlihat (sama seperti halaman open-bill) --}}
<button type="button" onclick="toggleCart()" class="flex fixed bottom-6 right-6 z-30 items-center gap-2 rounded-full theme-btn text-white text-sm font-medium px-5 py-3 min-h-[48px] shadow-lg transition-colors">
    🛒 Keranjang <span id="cartCountBadgeDesktop" class="hidden bg-amber-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-[11px] ml-1 font-bold">0</span>
</button>

{{-- Cart drawer --}}
<div id="cartOverlay" class="fixed inset-0 z-40 bg-stone-900/50 hidden" onclick="toggleCart()"></div>

<div id="cartPanel" class="fixed top-0 right-0 z-50 h-full w-full max-w-md bg-white border-l border-stone-200 flex flex-col" style="transform:translateX(100%);transition:transform 0.2s ease">
    <div class="flex justify-between items-center px-5 py-4 border-b border-stone-200 shrink-0">
        <h3 class="font-semibold text-lg text-stone-900">🛒 Keranjang</h3>
        <button type="button" onclick="toggleCart()" class="w-10 h-10 rounded-lg hover:bg-stone-100 flex items-center justify-center text-stone-500 text-xl leading-none">✕</button>
    </div>

    <div id="cartItemsContainer" class="flex-1 overflow-y-auto px-5 py-4">
        <div class="text-center py-10 text-stone-500">
            <div class="text-4xl mb-2 opacity-30">🛒</div>
            <p>Keranjang kosong</p>
            <p class="text-xs mt-1">Pilih menu dari daftar</p>
        </div>
    </div>

    <div class="border-t border-stone-200 px-5 py-4 shrink-0 bg-stone-50">
        <div class="mb-3">
            <label for="orderNotes" class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Catatan (opsional)</label>
            <textarea id="orderNotes" rows="2" placeholder="Catatan pesanan..." class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-sm text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition"></textarea>
        </div>

        <div class="mb-3">
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Metode Pembayaran</label>
            <div class="flex gap-2">
                <label class="pay-method flex-1 flex items-center gap-2 px-4 py-3 rounded-xl border-2 border-stone-200 cursor-pointer transition-colors min-h-[48px]">
                    <input type="radio" name="payment_method" value="cash" checked class="w-auto min-h-0" style="accent-color:var(--theme)">
                    <span class="text-lg">💰</span>
                    <span class="font-semibold text-sm">Tunai</span>
                </label>
                <label class="pay-method flex-1 flex items-center gap-2 px-4 py-3 rounded-xl border-2 border-stone-200 cursor-pointer transition-colors min-h-[48px]">
                    <input type="radio" name="payment_method" value="qris" class="w-auto min-h-0" style="accent-color:var(--theme)">
                    <span class="text-lg">💳</span>
                    <span class="font-semibold text-sm">QRIS</span>
                </label>
            </div>
        </div>

        <div class="flex justify-between items-center mb-3 py-2 border-t border-stone-200">
            <span class="font-semibold text-stone-500">Total</span>
            <span id="cartTotal" class="text-xl font-semibold text-stone-900 tabular-nums">Rp 0</span>
        </div>

        <button type="button" id="submitOrderBtn" disabled onclick="handleOrder()" class="w-full inline-flex items-center justify-center rounded-full bg-stone-300 text-stone-500 cursor-not-allowed text-base font-medium px-5 py-3.5 min-h-[52px] transition-colors">
            🛒 Pesan
        </button>
    </div>
</div>
@endsection

<div id="cashModal" class="fixed inset-0 z-[999] items-center justify-center bg-stone-900/50 p-4" style="display:none">
    <div class="bg-white rounded-2xl border border-stone-200 p-6 max-w-[400px] w-full">
        <h3 class="text-base font-semibold text-stone-900 mb-1">💰 Pembayaran Tunai</h3>
        <div id="cashItems" class="text-xs text-stone-500 mb-3 space-y-0.5 max-h-[150px] overflow-y-auto"></div>
        <div class="flex justify-between text-xs text-stone-500 mb-1">
            <span>Subtotal</span><span id="cashTotalNet" class="tabular-nums">Rp 0</span>
        </div>
        <div class="flex justify-between text-xs text-amber-700 mb-2">
            <span>Biaya Platform</span><span id="cashTotalFee" class="tabular-nums">Rp 0</span>
        </div>
        <div class="flex justify-between text-sm font-semibold text-stone-900 mb-4 pt-2 border-t border-stone-200">
            <span>Total</span><strong id="cashTotal" class="tabular-nums">Rp 0</strong>
        </div>
        <div class="mb-3">
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Uang Dibayar</label>
            <input type="number" id="cashBayar" placeholder="Jumlah uang" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-lg text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[52px]" oninput="hitungCash()">
        </div>
        <div id="cashKembaliInfo" class="mb-4 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm" style="display:none">
            <span class="text-emerald-700">Kembalian: <strong id="cashKembalian" class="text-emerald-800"></strong></span>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="closeCashModal()" class="flex-1 rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-3 min-h-[48px] transition-colors">Batal</button>
            <button type="button" id="btnCashBayar" onclick="payCash()" disabled class="flex-1 rounded-full bg-stone-300 text-stone-500 cursor-not-allowed text-sm font-medium px-5 py-3 min-h-[48px] transition-colors">Bayar</button>
        </div>
    </div>
</div>

@push('styles')
<style>
.cart-item { background: #fafaf9; border: 1px solid #e7e5e4; border-radius: 12px; padding: 12px; margin-bottom: 10px; }
.qty-btn { background: #ffffff; border: 1px solid #e7e5e4; border-radius: 8px; padding: 4px 12px; font-size: 1rem; cursor: pointer; min-width: 40px; min-height: 40px; color: #1c1917; font-weight: 600; }
.qty-btn:hover { background: #f5f5f4; }
.addon-chip { background: #ffffff; border: 1px solid #e7e5e4; border-radius: 9999px; padding: 6px 10px; font-size: 0.75rem; cursor: pointer; color: #44403c; user-select: none; }
.addon-chip.active { background: var(--theme); color: white; border-color: var(--theme); }
.cart-item input, .cart-item select { color: #1c1917; }
.pay-method:has(input:checked) { border-color: var(--theme); background-color: var(--theme); color: white; }
</style>
@endpush

@push('scripts')
<script>
const menuData = {
    @foreach($menus as $category => $items)
        @foreach($items as $menu)
        {{ $menu->id }}: {
            name: @json($menu->name),
            price: {{ $menu->price }},
            category: @json($category),
            type: @json($menu->category),
            hasSugar: {{ $menu->has_sugar_options ? 'true' : 'false' }},
            hasTemp: {{ $menu->has_temperature_options ? 'true' : 'false' }},
            hasSizes: {{ $menu->has_size_options ? 'true' : 'false' }},
            sizes: @json($menu->sizes ?: []),
            flavors: @json($menu->flavors ?: []),
            addons: [
                @foreach($menu->addons as $addon)
                { id: {{ $addon->id }}, name: @json($addon->name), price: {{ $addon->price }} },
                @endforeach
            ]
        },
        @endforeach
    @endforeach
};

let cart = []; let uidCounter = 0; let cartOpen = false;

function addToCart(menuId) {
    const item = menuData[menuId]; if (!item) return;
    const defaultSize = item.hasSizes && item.sizes.length > 0 ? item.sizes[0].name : null;
    cart.push({ uid: uidCounter++, menuId, qty: 1, sugarLevel: 'normal', temperature: 'cold', size: defaultSize, addons: [], itemNotes: '' });
    renderCart();
}

function removeFromCart(uid) { cart = cart.filter(i => i.uid !== uid); renderCart(); }

function updateQty(uid, delta) {
    const item = cart.find(i => i.uid === uid); if (!item) return;
    item.qty += delta; if (item.qty <= 0) { removeFromCart(uid); return; }
    renderCart();
}

function updateField(uid, field, value) {
    const item = cart.find(i => i.uid === uid); if (!item) return;
    item[field] = value; renderCart();
}

function toggleAddon(uid, addonId) {
    const item = cart.find(i => i.uid === uid); if (!item) return;
    const idx = item.addons.indexOf(addonId);
    idx === -1 ? item.addons.push(addonId) : item.addons.splice(idx, 1);
    renderCart();
}

function renderCart() {
    const container = document.getElementById('cartItemsContainer');
    const totalEl = document.getElementById('cartTotal');
    const badgeDesktop = document.getElementById('cartCountBadgeDesktop');
    const submitBtn = document.getElementById('submitOrderBtn');
    let total = 0;

    if (cart.length === 0) {
        container.innerHTML = '<div style="text-align:center;padding:40px 0;color:#78716c;"><div style="font-size:2.5rem;margin-bottom:8px;opacity:0.4;">🛒</div><p>Keranjang kosong</p><p style="font-size:0.8rem;margin-top:4px;">Pilih menu dari daftar</p></div>';
        totalEl.textContent = 'Rp 0';
        if (badgeDesktop) badgeDesktop.style.display = 'none';
        setBtn(false); return;
    }

    if (badgeDesktop) { badgeDesktop.style.display = 'flex'; badgeDesktop.textContent = cart.length; }
    let html = '';

    cart.forEach(item => {
        const menu = menuData[item.menuId]; if (!menu) return;
        const sizeDiff = menu.hasSizes && item.size ? ((menu.sizes||[]).find(s=>s.name===item.size)||{}).price_diff||0 : 0;
        const addonTotal = item.addons.reduce((s, aid) => { const a = (menu.addons||[]).find(x => x.id===aid); return s + (a?a.price:0); }, 0);
        const subtotal = (menu.price + sizeDiff + addonTotal) * item.qty;
        total += subtotal;

        html += '<div class="cart-item">';
        html += '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">';
        html += '<div><strong style="font-size:0.9rem;">'+esc(menu.name)+'</strong> <span style="color:#a8a29e;font-size:0.8rem;">×'+item.qty+'</span></div>';
        html += '<span style="font-weight:600;color:#1c1917;">Rp '+subtotal.toLocaleString('id-ID')+'</span></div>';

        html += '<div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">';
        html += '<button type="button" onclick="updateQty('+item.uid+',-1)" class="qty-btn">−</button>';
        html += '<span style="font-weight:600;min-width:24px;text-align:center;">'+item.qty+'</span>';
        html += '<button type="button" onclick="updateQty('+item.uid+',1)" class="qty-btn">+</button>';
        html += '<div style="flex:1;"></div>';
        html += '<button type="button" onclick="removeFromCart('+item.uid+')" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;border-radius:8px;padding:6px 10px;font-size:0.8rem;cursor:pointer;min-height:40px;">Hapus</button></div>';

        if (menu.hasSizes && menu.sizes && menu.sizes.length > 0) {
            html += '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;">';
            html += '<select onchange="updateField('+item.uid+',\'size\',this.value)" style="padding:8px;border:1px solid #e7e5e4;border-radius:8px;background:white;color:#1c1917;font-size:0.8rem;min-height:40px;">';
            menu.sizes.forEach(sz => {
                const sel = item.size === sz.name ? ' selected' : '';
                const extra = sz.price_diff > 0 ? ' (+'+sz.price_diff.toLocaleString('id-ID')+')' : '';
                html += '<option value="'+esc(sz.name)+'"'+sel+'>'+esc(sz.name)+extra+'</option>';
            });
            html += '</select></div>';
        }

        if (menu.type === 'drinks' && (menu.hasSugar || menu.hasTemp)) {
            html += '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;">';
            if (menu.hasSugar) {
            html += '<select onchange="updateField('+item.uid+',\'sugarLevel\',this.value)" style="padding:8px;border:1px solid #e7e5e4;border-radius:8px;background:white;color:#1c1917;font-size:0.8rem;min-height:40px;">';
            html += '<option value="normal"'+ (item.sugarLevel==='normal'?' selected':'') +'>Gula: Normal</option>';
            html += '<option value="less"'+ (item.sugarLevel==='less'?' selected':'') +'>Less</option>';
            html += '<option value="no_sugar"'+ (item.sugarLevel==='no_sugar'?' selected':'') +'>No Sugar</option></select>';
            }
            if (menu.hasTemp) {
            html += '<select onchange="updateField('+item.uid+',\'temperature\',this.value)" style="padding:8px;border:1px solid #e7e5e4;border-radius:8px;background:white;color:#1c1917;font-size:0.8rem;min-height:40px;">';
            html += '<option value="cold"'+ (item.temperature==='cold'?' selected':'') +'>Cold</option>';
            html += '<option value="hot"'+ (item.temperature==='hot'?' selected':'') +'>Hot</option></select>';
            }
            html += '</div>';
        }

        if (menu.flavors && menu.flavors.length > 0) {
            html += '<div style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:6px;">';
            menu.flavors.forEach(f => {
                const active = item.flavor === f;
                html += '<span onclick="updateField('+item.uid+',\'flavor\',\''+esc(f)+'\')" class="addon-chip'+ (active?' active':'') +'">'+(active?'✓ ':'')+esc(f)+'</span>';
            });
            html += '</div>';
        }

        if ((menu.addons||[]).length > 0) {
            html += '<div style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:6px;">';
            menu.addons.forEach(addon => {
                const active = item.addons.includes(addon.id);
                html += '<span class="addon-chip'+ (active?' active':'') +'" onclick="toggleAddon('+item.uid+','+addon.id+')">'+(active?'✓ ':'+ ')+esc(addon.name)+' ('+addon.price.toLocaleString('id-ID')+')</span>';
            });
            html += '</div>';
        }

        html += '<input type="text" placeholder="Catatan item" value="'+esc(item.itemNotes)+'" onchange="updateField('+item.uid+',\'itemNotes\',this.value)" style="width:100%;padding:8px 12px;border:1px solid #e7e5e4;border-radius:8px;background:white;color:#1c1917;font-size:0.8rem;min-height:40px;">';
        html += '</div>';
    });

    container.innerHTML = html;
    totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
    setBtn(true);
}

function setBtn(enabled) {
    const btn = document.getElementById('submitOrderBtn');
    if (enabled && cart.length > 0) {
        btn.disabled = false;
        btn.className = 'w-full inline-flex items-center justify-center rounded-full theme-btn text-white text-base font-medium px-5 py-3.5 min-h-[52px] transition-colors cursor-pointer';
    } else {
        btn.disabled = true;
        btn.className = 'w-full inline-flex items-center justify-center rounded-full bg-stone-300 text-stone-500 cursor-not-allowed text-base font-medium px-5 py-3.5 min-h-[52px] transition-colors';
    }
}

function toggleCart() {
    cartOpen = !cartOpen;
    document.getElementById('cartPanel').style.transform = cartOpen ? 'translateX(0)' : 'translateX(100%)';
    document.getElementById('cartOverlay').style.display = cartOpen ? 'block' : 'none';
}

function submitOrder() {
    const form = document.getElementById('orderForm');
    const pm = document.querySelector('input[name="payment_method"]:checked');
    if (!pm || cart.length === 0) return;

    form.querySelectorAll('.cart-hidden').forEach(el => el.remove());

    cart.forEach((item, idx) => {
        const fields = [
            { name: 'items['+idx+'][menu_id]', value: item.menuId },
            { name: 'items['+idx+'][quantity]', value: item.qty },
            { name: 'items['+idx+'][sugar_level]', value: item.sugarLevel || '' },
            { name: 'items['+idx+'][temperature]', value: item.temperature || '' },
            { name: 'items['+idx+'][size]', value: item.size || '' },
            { name: 'items['+idx+'][item_notes]', value: item.itemNotes },
        ];
        fields.forEach(f => {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = f.name; input.value = f.value;
            input.className = 'cart-hidden'; form.appendChild(input);
        });
        item.addons.forEach(addonId => {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = 'items['+idx+'][addons][]';
            input.value = addonId; input.className = 'cart-hidden'; form.appendChild(input);
        });
    });

    const notesInput = document.createElement('input');
    notesInput.type = 'hidden'; notesInput.name = 'notes';
    notesInput.value = document.getElementById('orderNotes').value;
    notesInput.className = 'cart-hidden'; form.appendChild(notesInput);

    const pmInput = document.createElement('input');
    pmInput.type = 'hidden'; pmInput.name = 'payment_method';
    pmInput.value = pm.value;
    pmInput.className = 'cart-hidden'; form.appendChild(pmInput);

    form.submit();
}

function handleOrder() {
    const pm = document.querySelector('input[name="payment_method"]:checked');
    if (!pm || cart.length === 0) return;
    const net = cart.reduce((s, item) => {
        const menu = menuData[item.menuId]; if (!menu) return s;
        const addonTotal = item.addons.reduce((a, aid) => { const x = (menu.addons||[]).find(z=>z.id===aid); return a+(x?x.price:0); }, 0);
        return s + (menu.price + addonTotal) * item.qty;
    }, 0);
    const fee = pm.value === 'cash' ? 100 : 0;
    const gross = net + fee;
    if (pm.value === 'cash') {
        openCashModal(net, fee, gross);
    } else {
        submitOrder();
    }
}

function openCashModal(net, fee, gross) {
    currentCashTotal = gross;
    const itemsHtml = cart.map(item => {
        const menu = menuData[item.menuId]; if (!menu) return '';
        return '<div class="flex justify-between text-xs"><span>'+item.qty+'× '+esc(menu.name)+'</span><span class="tabular-nums">Rp '+(menu.price*item.qty).toLocaleString("id-ID")+'</span></div>';
    }).join('');
    document.getElementById('cashItems').innerHTML = itemsHtml || '<div class="text-stone-400">Tidak ada item</div>';
    document.getElementById('cashTotalNet').textContent = 'Rp ' + net.toLocaleString('id-ID');
    document.getElementById('cashTotalFee').textContent = 'Rp ' + fee.toLocaleString('id-ID');
    document.getElementById('cashTotal').textContent = 'Rp ' + gross.toLocaleString('id-ID');
    document.getElementById('cashBayar').value = '';
    document.getElementById('cashKembaliInfo').style.display = 'none';
    document.getElementById('btnCashBayar').disabled = true;
    document.getElementById('btnCashBayar').className = 'w-full rounded-full bg-stone-300 text-stone-500 cursor-not-allowed text-sm font-medium px-5 py-3 min-h-[48px] transition-colors';
    document.getElementById('cashModal').style.display = 'flex';
    setTimeout(() => document.getElementById('cashBayar').focus(), 100);
}

function closeCashModal() { document.getElementById('cashModal').style.display = 'none'; }

function hitungCash() {
    const bayar = parseInt(document.getElementById('cashBayar').value) || 0;
    const kembali = bayar - currentCashTotal;
    const info = document.getElementById('cashKembaliInfo');
    const btn = document.getElementById('btnCashBayar');
    if (bayar >= currentCashTotal && currentCashTotal > 0) {
        info.style.display = 'block';
        document.getElementById('cashKembalian').textContent = 'Rp ' + kembali.toLocaleString('id-ID');
        btn.disabled = false;
        btn.className = 'w-full rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-3 min-h-[48px] transition-colors cursor-pointer';
    } else {
        info.style.display = 'none';
        btn.disabled = true;
        btn.className = 'w-full rounded-full bg-stone-300 text-stone-500 cursor-not-allowed text-sm font-medium px-5 py-3 min-h-[48px] transition-colors';
    }
}

function payCash() { submitOrder(); closeCashModal(); }

function esc(s) { return s ? s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;') : ''; }

let currentCashTotal = 0;
</script>
@endpush

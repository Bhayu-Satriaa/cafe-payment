@php $activeMenu = 'open-bill'; @endphp
@extends('layouts.admin')

@section('title', ($isTakeaway ?? false) ? 'Order - Kasir' : 'Open Bill - Kasir')
@section('header', ($isTakeaway ?? false) ? 'Order' : 'Open Bill')
@section('subtitle', ($isTakeaway ?? false) ? 'Pesan untuk dibawa pulang' : 'Meja '.($table->code ?? '-'))

@php
$table = $table ?? null;
$menus = $menus ?? collect();
$tableCode = $table ? $table->code : 'TAKEAWAY';
$existingBill = $existingBill ?? null;
$isTakeaway = $isTakeaway ?? ($tableCode === 'TAKEAWAY');
$isAdding = !$isTakeaway && $existingBill && $existingBill->items->count();
@endphp

@section('content')
<div class="pb-32">
    <div class="mb-4">
        <p class="text-sm text-stone-500">
            @if($isTakeaway)
            🛍️ Pesanan Baru
            @else
            🪑 Meja <strong class="text-stone-900">{{ $tableCode }}</strong>
            @if($isAdding)
            <span class="text-amber-700 font-medium"> · Bill {{ $existingBill->order_number }}</span>
            @endif
            @endif
        </p>
    </div>

    @if($isAdding)
    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 mb-4">
        <div class="flex items-center justify-between mb-2">
            <div>
                <h4 class="text-sm font-semibold text-amber-800">Bill {{ $existingBill->order_number }}</h4>
                @if($existingBill->customer_name)
                <p class="text-xs text-amber-700 mt-0.5">👤 {{ $existingBill->customer_name }}</p>
                @endif
            </div>
            <span class="text-amber-700 font-semibold tabular-nums">Rp {{ number_format($existingBill->total + $existingBill->unique_code, 0, ',', '.') }}</span>
        </div>
        <div class="text-xs text-amber-600 space-y-0.5">
            @foreach($existingBill->items as $item)
            <div>{{ $item->quantity }}× {{ $item->menu->name }}</div>
            @endforeach
        </div>
    </div>
    @endif

    <form id="orderForm" action="{{ route('cashier.order.store', ['table' => $tableCode]) }}" method="POST">
    @csrf
    @if($isAdding)
    <input type="hidden" name="customer_name" value="{{ $existingBill->customer_name }}">
    @else
    <div class="bg-white border border-stone-200 rounded-2xl p-5 mb-4">
        <div class="flex gap-3 items-end flex-wrap">
            <div class="flex-[2] min-w-[180px]">
                <label for="customerName" class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama Pelanggan</label>
                <input type="text" id="customerName" name="customer_name" required placeholder="Nama pelanggan..." value="{{ old('customer_name') }}" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div class="flex-1 min-w-[140px]">
                <label for="tableSelect" class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Meja</label>
                <select id="tableSelect" onchange="if(this.value!=='{{ $tableCode }}') changeTable(this.value)" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    <option value="TAKEAWAY" {{ $isTakeaway ? 'selected' : '' }}>🛍️ Take Away</option>
                    @foreach($tables ?? [] as $t)
                    <option value="{{ $t->code }}" {{ $tableCode === $t->code && !$isTakeaway ? 'selected' : '' }}>🪑 {{ $t->code }}{{ $t->name ? ' - '.$t->name : '' }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
    @endif

    @foreach($menus as $category => $items)
    <div class="mb-5">
        <h3 class="text-sm font-medium text-stone-500 uppercase tracking-wider mb-3">{{ $category }}</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-4 xl:grid-cols-5 gap-3">
            @foreach($items as $menu)
            @php $menuAddons = $menu->addons ?? collect(); @endphp
            <div class="bg-white border border-stone-200 rounded-2xl overflow-hidden hover:border-stone-400 transition-colors flex flex-col group">
                <div class="relative w-full overflow-hidden" style="padding-top:66.67%">
                    @if($menu->image)
                    <img src="{{ Storage::url($menu->image) }}" alt="{{ $menu->name }}" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                    @else
                    <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-stone-100 to-stone-200">
                        <span class="text-3xl opacity-30">{{ $menu->category === 'drinks' ? '☕' : '🍔' }}</span>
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

{{-- Floating cart button — fixed bottom right --}}
<button type="button" onclick="toggleCart()" id="cartToggleBtn" style="position:fixed;bottom:1.5rem;right:1.5rem;z-index:30;display:inline-flex;align-items:center;gap:0.5rem;border-radius:9999px;background-color:var(--theme);color:white;font-size:0.875rem;font-weight:500;padding:0.75rem 1.25rem;min-height:48px;box-shadow:0 4px 16px rgba(0,0,0,0.2);border:none;cursor:pointer;">
    🛒 Keranjang <span id="cartCountBadge" style="display:none;background:#f59e0b;color:white;border-radius:9999px;width:20px;height:20px;align-items:center;justify-content:center;font-size:11px;font-weight:700;">0</span>
</button>

{{-- Cart overlay --}}
<div id="cartOverlay" style="display:none;position:fixed;inset:0;z-index:40;background:rgba(28,25,23,0.5);" onclick="toggleCart()"></div>

{{-- Cart panel --}}
<div id="cartPanel" style="position:fixed;top:0;right:0;z-index:50;height:100dvh;width:100%;max-width:28rem;background:white;border-left:1px solid #e7e5e4;display:flex;flex-direction:column;transform:translateX(100%);transition:transform 0.2s ease;">

    {{-- Header --}}
    <div style="display:flex;justify-content:space-between;align-items:center;padding:0.875rem 1.25rem;border-bottom:1px solid #e7e5e4;flex-shrink:0;">
        <div>
            <div style="font-weight:600;font-size:1rem;color:#1c1917;">🛒 {{ $isAdding ? 'Tambah ke Bill' : 'Pesanan Baru' }}</div>
            @if($isAdding && $existingBill->customer_name)
            <div style="font-size:0.75rem;color:#78716c;margin-top:0.1rem;">👤 {{ $existingBill->customer_name }}</div>
            @endif
        </div>
        <button type="button" onclick="toggleCart()" style="width:36px;height:36px;border-radius:8px;border:none;background:transparent;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#78716c;font-size:1.1rem;flex-shrink:0;">✕</button>
    </div>

    {{-- Items — scrollable area --}}
    <div id="cartItemsContainer" style="flex:1;overflow-y:auto;padding:0.75rem 1rem;">
        <div style="text-align:center;padding:3rem 0;color:#78716c;">
            <div style="font-size:2.5rem;margin-bottom:0.5rem;opacity:0.3;">🛒</div>
            <p style="font-size:0.875rem;">Belum ada item</p>
            <p style="font-size:0.75rem;margin-top:0.25rem;color:#a8a29e;">Pilih menu dari daftar</p>
        </div>
    </div>

    {{-- Footer --}}
    <div style="border-top:1px solid #e7e5e4;padding:0.75rem 1rem;flex-shrink:0;background:#fafaf9;">
        <textarea id="orderNotes" rows="1" placeholder="Catatan pesanan (opsional)..." style="width:100%;border:1px solid #e7e5e4;border-radius:0.75rem;padding:0.5rem 0.875rem;font-size:0.8rem;color:#1c1917;background:white;outline:none;resize:none;box-sizing:border-box;margin-bottom:0.5rem;display:block;"></textarea>

        @if($isTakeaway)
        <div style="display:flex;gap:0.5rem;margin-bottom:0.5rem;">
            <label class="pay-method" style="flex:1;display:flex;align-items:center;gap:0.4rem;padding:0.5rem 0.75rem;border-radius:0.75rem;border:2px solid #e7e5e4;cursor:pointer;min-height:40px;">
                <input type="radio" name="payment_method" value="cash" checked style="accent-color:var(--theme);">
                <span>💰</span><span style="font-weight:600;font-size:0.8rem;">Tunai</span>
            </label>
            <label class="pay-method" style="flex:1;display:flex;align-items:center;gap:0.4rem;padding:0.5rem 0.75rem;border-radius:0.75rem;border:2px solid #e7e5e4;cursor:pointer;min-height:40px;">
                <input type="radio" name="payment_method" value="qris" style="accent-color:var(--theme);">
                <span>💳</span><span style="font-weight:600;font-size:0.8rem;">QRIS</span>
            </label>
        </div>
        @endif

        <div style="display:flex;justify-content:space-between;align-items:center;padding:0.375rem 0;border-top:1px solid #e7e5e4;margin-bottom:0.5rem;">
            <span style="font-weight:600;color:#78716c;font-size:0.875rem;">Total</span>
            <span id="cartTotal" style="font-size:1.125rem;font-weight:700;color:#1c1917;">Rp 0</span>
        </div>

        <button type="button" id="submitOrderBtn" disabled onclick="submitOrder()" style="width:100%;border-radius:9999px;background:#d6d3d1;color:#78716c;font-size:0.875rem;font-weight:500;padding:0.75rem;min-height:46px;border:none;cursor:not-allowed;display:flex;align-items:center;justify-content:center;gap:0.25rem;">
            {{ $isAdding ? '🛒 Tambah ke Bill' : ($isTakeaway ? '🛒 Pesan & Bayar' : '🛒 Simpan Bill') }}
        </button>
    </div>
</div>
@endsection

@push('styles')
<style>
.cart-item { background:#fafaf9; border:1px solid #e7e5e4; border-radius:12px; padding:10px; margin-bottom:8px; }
.qty-btn { background:#fff; border:1px solid #e7e5e4; border-radius:8px; padding:4px 12px; font-size:1rem; cursor:pointer; min-width:38px; min-height:38px; color:#1c1917; font-weight:600; }
.qty-btn:hover { background:#f5f5f4; }
.addon-chip { background:#fff; border:1px solid #e7e5e4; border-radius:9999px; padding:5px 10px; font-size:0.75rem; cursor:pointer; color:#44403c; user-select:none; }
.addon-chip.active { background:var(--theme); color:white; border-color:var(--theme); }
.cart-item input, .cart-item select { color:#1c1917; }
.pay-method:has(input:checked) { border-color:var(--theme); background-color:var(--theme); color:white; }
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
    const totalEl   = document.getElementById('cartTotal');
    const badge     = document.getElementById('cartCountBadge');
    let total = 0;

    if (cart.length === 0) {
        container.innerHTML = '<div style="text-align:center;padding:3rem 0;color:#78716c;"><div style="font-size:2.5rem;margin-bottom:0.5rem;opacity:0.3;">🛒</div><p style="font-size:0.875rem;">Belum ada item</p><p style="font-size:0.75rem;margin-top:0.25rem;color:#a8a29e;">Pilih menu dari daftar</p></div>';
        totalEl.textContent = 'Rp 0';
        badge.style.display = 'none';
        setBtn(false); return;
    }

    badge.style.display = 'inline-flex'; badge.textContent = cart.length;
    let html = '';

    cart.forEach(item => {
        const menu = menuData[item.menuId]; if (!menu) return;
        const sizeDiff   = menu.hasSizes && item.size ? ((menu.sizes||[]).find(s=>s.name===item.size)||{}).price_diff||0 : 0;
        const addonTotal = item.addons.reduce((s,aid) => { const a=(menu.addons||[]).find(x=>x.id===aid); return s+(a?a.price:0); }, 0);
        const subtotal   = (menu.price + sizeDiff + addonTotal) * item.qty;
        total += subtotal;

        html += '<div class="cart-item">';
        html += '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">';
        html += '<strong style="font-size:0.875rem;color:#1c1917;">'+esc(menu.name)+'</strong>';
        html += '<span style="font-weight:600;font-size:0.875rem;color:#1c1917;white-space:nowrap;margin-left:8px;">Rp '+subtotal.toLocaleString('id-ID')+'</span></div>';

        html += '<div style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">';
        html += '<button type="button" onclick="updateQty('+item.uid+',-1)" class="qty-btn">−</button>';
        html += '<span style="font-weight:600;min-width:24px;text-align:center;font-size:0.9rem;">'+item.qty+'</span>';
        html += '<button type="button" onclick="updateQty('+item.uid+',1)" class="qty-btn">+</button>';
        html += '<div style="flex:1;"></div>';
        html += '<button type="button" onclick="removeFromCart('+item.uid+')" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;border-radius:8px;padding:4px 10px;font-size:0.75rem;cursor:pointer;min-height:36px;white-space:nowrap;">Hapus</button></div>';

        if (menu.hasSizes && menu.sizes && menu.sizes.length > 0) {
            html += '<select onchange="updateField('+item.uid+',\'size\',this.value)" style="width:100%;padding:6px 8px;border:1px solid #e7e5e4;border-radius:8px;background:white;color:#1c1917;font-size:0.8rem;min-height:36px;margin-bottom:6px;">';
            menu.sizes.forEach(sz => {
                const extra = sz.price_diff > 0 ? ' (+'+sz.price_diff.toLocaleString('id-ID')+')' : '';
                html += '<option value="'+esc(sz.name)+'"'+(item.size===sz.name?' selected':'')+'>'+esc(sz.name)+extra+'</option>';
            });
            html += '</select>';
        }

        if (menu.type === 'drinks' && (menu.hasSugar || menu.hasTemp)) {
            html += '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:6px;">';
            if (menu.hasSugar) {
                html += '<select onchange="updateField('+item.uid+',\'sugarLevel\',this.value)" style="padding:6px 8px;border:1px solid #e7e5e4;border-radius:8px;background:white;color:#1c1917;font-size:0.8rem;min-height:36px;">';
                html += '<option value="normal"'+(item.sugarLevel==='normal'?' selected':'')+'>Gula: Normal</option>';
                html += '<option value="less"'+(item.sugarLevel==='less'?' selected':'')+'>Less</option>';
                html += '<option value="no_sugar"'+(item.sugarLevel==='no_sugar'?' selected':'')+'>No Sugar</option></select>';
            }
            if (menu.hasTemp) {
                html += '<select onchange="updateField('+item.uid+',\'temperature\',this.value)" style="padding:6px 8px;border:1px solid #e7e5e4;border-radius:8px;background:white;color:#1c1917;font-size:0.8rem;min-height:36px;">';
                html += '<option value="cold"'+(item.temperature==='cold'?' selected':'')+'>Cold</option>';
                html += '<option value="hot"'+(item.temperature==='hot'?' selected':'')+'>Hot</option></select>';
            }
            html += '</div>';
        }

        if (menu.flavors && menu.flavors.length > 0) {
            html += '<div style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:5px;">';
            menu.flavors.forEach(f => {
                const a = item.flavor === f;
                html += '<span onclick="updateField('+item.uid+',\'flavor\',\''+esc(f)+'\')" class="addon-chip'+(a?' active':'')+'">'+( a?'✓ ':'')+esc(f)+'</span>';
            });
            html += '</div>';
        }

        if ((menu.addons||[]).length > 0) {
            html += '<div style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:5px;">';
            menu.addons.forEach(addon => {
                const a = item.addons.includes(addon.id);
                html += '<span class="addon-chip'+(a?' active':'')+'" onclick="toggleAddon('+item.uid+','+addon.id+')">'+(a?'✓ ':'+ ')+esc(addon.name)+' ('+addon.price.toLocaleString('id-ID')+')</span>';
            });
            html += '</div>';
        }

        html += '<input type="text" placeholder="Catatan item..." value="'+esc(item.itemNotes)+'" onchange="updateField('+item.uid+',\'itemNotes\',this.value)" style="width:100%;padding:6px 10px;border:1px solid #e7e5e4;border-radius:8px;background:white;color:#1c1917;font-size:0.8rem;min-height:34px;box-sizing:border-box;">';
        html += '</div>';
    });

    container.innerHTML = html;
    totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
    setBtn(true);
}

function setBtn(on) {
    const btn = document.getElementById('submitOrderBtn');
    btn.disabled = !on;
    btn.style.background  = on ? 'var(--theme)' : '#d6d3d1';
    btn.style.color       = on ? 'white' : '#78716c';
    btn.style.cursor      = on ? 'pointer' : 'not-allowed';
}

function toggleCart() {
    cartOpen = !cartOpen;
    document.getElementById('cartPanel').style.transform   = cartOpen ? 'translateX(0)' : 'translateX(100%)';
    document.getElementById('cartOverlay').style.display   = cartOpen ? 'block' : 'none';
}

function submitOrder() {
    const form = document.getElementById('orderForm');
    if (cart.length === 0) return;

    @if($isTakeaway)
    const pm = document.querySelector('input[name="payment_method"]:checked');
    if (!pm) return;
    @endif

    form.querySelectorAll('.cart-hidden').forEach(el => el.remove());

    cart.forEach((item, idx) => {
        [
            ['items['+idx+'][menu_id]',    item.menuId],
            ['items['+idx+'][quantity]',   item.qty],
            ['items['+idx+'][sugar_level]',item.sugarLevel || ''],
            ['items['+idx+'][temperature]',item.temperature || ''],
            ['items['+idx+'][size]',       item.size || ''],
            ['items['+idx+'][item_notes]', item.itemNotes],
        ].forEach(([name, value]) => {
            const inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = name; inp.value = value;
            inp.className = 'cart-hidden'; form.appendChild(inp);
        });
        item.addons.forEach(addonId => {
            const inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = 'items['+idx+'][addons][]';
            inp.value = addonId; inp.className = 'cart-hidden'; form.appendChild(inp);
        });
    });

    const notesInp = document.createElement('input');
    notesInp.type = 'hidden'; notesInp.name = 'notes';
    notesInp.value = document.getElementById('orderNotes').value;
    notesInp.className = 'cart-hidden'; form.appendChild(notesInp);

    @if($isTakeaway)
    const pmInp = document.createElement('input');
    pmInp.type = 'hidden'; pmInp.name = 'payment_method';
    pmInp.value = pm.value; pmInp.className = 'cart-hidden'; form.appendChild(pmInp);
    @endif

    form.submit();
}

function changeTable(code) { window.location.href = '/cashier/open-bill/' + code; }
function esc(s) { return s ? s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;') : ''; }
</script>
@endpush

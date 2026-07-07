@php $activeMenu = 'menu'; @endphp
@extends('layouts.admin')

@section('title', 'Kelola Menu')
@section('header', 'Kelola Menu')
@section('subtitle', 'Tambah dan atur menu, add-ons, dan konfigurasi')

@section('content')

{{-- Category management --}}
<div class="bg-white border border-stone-200 rounded-2xl p-6 mb-5">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-base font-semibold text-stone-900">Kategori Menu</h3>
        <span class="text-xs text-stone-400">Kelompokkan menu sesuai jenisnya (Coffee, Non Coffee, Dessert…)</span>
    </div>

    @if($categories->isEmpty())
    <p class="text-sm text-stone-400 mb-4">Belum ada kategori. Tanpa kategori, menu dikelompokkan otomatis sebagai "Minuman" atau "Makanan".</p>
    @else
    <div class="flex flex-wrap gap-2 mb-4">
        @foreach($categories as $cat)
        <div class="flex items-center gap-1.5 bg-stone-50 border border-stone-200 rounded-full pl-4 pr-1.5 py-1.5">
            <span class="text-sm font-medium text-stone-900">{{ $cat->name }}</span>
            <form action="{{ route('cashier.categories.destroy', $cat) }}" method="POST" class="inline" onsubmit="return confirm('Hapus kategori {{ addslashes($cat->name) }}?')">
                @csrf @method('DELETE')
                <button type="submit" class="w-5 h-5 rounded-full bg-stone-200 hover:bg-red-100 hover:text-red-600 text-stone-500 flex items-center justify-center text-xs transition">✕</button>
            </form>
        </div>
        @endforeach
    </div>
    @endif

    <form action="{{ route('cashier.categories.store') }}" method="POST" class="flex flex-wrap gap-3 items-end">
        @csrf
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Nama Kategori Baru</label>
            <input type="text" name="name" required placeholder="Non Coffee, Coffee, Tea, Dessert, Main Dish…"
                class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
        </div>
        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">
            + Tambah
        </button>
    </form>
</div>

<div class="bg-white border border-stone-200 rounded-2xl p-6 mb-5">
    <h3 class="text-base font-semibold text-stone-900 mb-4">Tambah Menu</h3>
    <form action="{{ route('cashier.menu.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama</label>
                <input type="text" name="name" required placeholder="Es Kopi Susu" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Harga (Rp)</label>
                <input type="number" name="price" required placeholder="25000" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Modal / HPP (Rp)</label>
                <input type="number" name="cost" placeholder="15000" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Jenis</label>
                <select name="jenis" id="jenisSelect" onchange="toggleDrinkOptions(this.value)" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    <option value="drinks">☕ Minuman</option>
                    <option value="food">🍔 Makanan</option>
                </select>
            </div>
            @if($categories->isNotEmpty())
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Kategori <span class="normal-case font-normal text-stone-400">(opsional)</span></label>
                <div class="flex flex-wrap gap-2" id="addCatChips">
                    <label class="cursor-pointer" onclick="selectCatChip('addCatChips', this)">
                        <input type="radio" name="menu_category_id" value="" class="sr-only" checked>
                        <span class="cat-chip inline-flex items-center px-3.5 py-1.5 rounded-full border text-sm transition border-stone-900 bg-stone-900 text-white">Tanpa Kategori</span>
                    </label>
                    @foreach($categories as $cat)
                    <label class="cursor-pointer" onclick="selectCatChip('addCatChips', this)">
                        <input type="radio" name="menu_category_id" value="{{ $cat->id }}" class="sr-only">
                        <span class="cat-chip inline-flex items-center px-3.5 py-1.5 rounded-full border border-stone-200 text-sm text-stone-700 transition">{{ $cat->name }}</span>
                    </label>
                    @endforeach
                </div>
            </div>
            @endif
            <div>
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Foto Menu</label>
                <input type="file" name="image" accept="image/*" class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-700 file:mr-3 file:py-1 file:px-3 file:rounded-full file:border-0 file:bg-stone-100 file:text-stone-700 file:text-xs file:font-medium hover:file:bg-stone-200 min-h-[44px]">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Deskripsi</label>
                <textarea name="description" rows="2" placeholder="Kopi susu dengan gula aren..." class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition"></textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Rasa (opsional, pisah koma)</label>
                <input type="text" name="flavors" placeholder="Original, Coklat, Strawberry" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div id="drinkOptions">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Opsi Minuman</label>
                <div class="space-y-2">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="has_sugar_options" value="1" class="w-5 h-5 rounded border-stone-300 theme-accent focus:ring-0">
                        <span class="text-sm text-stone-700">Tampilkan pilihan Level Gula</span>
                    </label>
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="has_temperature_options" value="1" class="w-5 h-5 rounded border-stone-300 theme-accent focus:ring-0">
                        <span class="text-sm text-stone-700">Tampilkan pilihan Hot / Cold</span>
                    </label>
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="has_size_options" value="1" id="hasSizeOptions" onchange="toggleSizeFields()" class="w-5 h-5 rounded border-stone-300 theme-accent focus:ring-0">
                        <span class="text-sm text-stone-700">Tampilkan pilihan Ukuran (Reguler/Large dll)</span>
                    </label>
                </div>
                <div id="sizeFields" class="hidden mt-3 border border-stone-200 rounded-xl p-4">
                    <p class="text-xs text-stone-500 mb-2">Tambahkan ukuran beserta selisih harga (0 = harga dasar)</p>
                    <div id="sizeRows">
                        <div class="flex gap-2 mb-2 size-row">
                            <input type="text" name="size_name[]" placeholder="Reguler" class="flex-[2] min-w-0 border border-stone-200 rounded-xl px-3 py-2 text-sm text-stone-900 placeholder-stone-400 focus:border-stone-900 outline-none min-h-[40px]">
                            <input type="number" name="size_price[]" placeholder="Selisih harga" min="0" value="0" class="flex-1 min-w-0 border border-stone-200 rounded-xl px-3 py-2 text-sm text-stone-900 placeholder-stone-400 focus:border-stone-900 outline-none min-h-[40px]">
                            <button type="button" onclick="this.closest('.size-row').remove()" class="text-red-400 hover:text-red-600 px-2 text-sm shrink-0">✕</button>
                        </div>
                    </div>
                    <button type="button" onclick="addSizeRow()" class="text-sm theme-link font-medium mt-1">+ Tambah Ukuran</button>
                </div>
            </div>
        </div>

        <div class="mt-5 border-t border-stone-200 pt-5">
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-3">Add-ons (opsional)</label>
            <div id="addonFields">
                <div class="flex gap-2 mb-2 addon-row">
                    <input type="text" name="addon_name[]" placeholder="Nama add-on" class="flex-[2] border border-stone-200 rounded-xl px-4 py-2.5 text-sm text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    <input type="number" name="addon_price[]" placeholder="Harga" min="0" class="flex-1 border border-stone-200 rounded-xl px-4 py-2.5 text-sm text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    <button type="button" onclick="this.closest('.addon-row').remove()" class="text-red-500 hover:bg-red-50 rounded-lg px-2 text-sm">✕</button>
                </div>
            </div>
            <button type="button" onclick="addAddonField()" class="text-sm theme-link font-medium mt-1">+ Tambah Add-on</button>
        </div>

        <div class="mt-5">
            <button type="submit" class="inline-flex items-center justify-center rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-6 py-3 min-h-[44px] transition-colors">
                Tambah Menu
            </button>
        </div>
    </form>
</div>

<div class="bg-white border border-stone-200 rounded-2xl p-6">
    <h3 class="text-base font-semibold text-stone-900 mb-4">Daftar Menu</h3>
    <div class="overflow-x-auto -mx-2">
        <table class="w-full">
            <thead>
                <tr class="border-b border-stone-200">
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Foto</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Nama</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Harga</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Modal</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Kategori</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Add-ons</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Opsi</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($menus as $menu)
                <tr class="border-b border-stone-100">
                    <td class="px-2 py-3">
                        @if($menu->image)
                        <img src="{{ Storage::url($menu->image) }}" class="w-10 h-10 rounded-lg object-cover bg-stone-100" alt="{{ $menu->name }}">
                        @else
                        <div class="w-10 h-10 rounded-lg bg-stone-100 flex items-center justify-center text-lg">
                            {{ $menu->category === 'drinks' ? '☕' : '🍔' }}
                        </div>
                        @endif
                    </td>
                    <td class="px-2 py-3">
                        <div class="font-medium text-stone-900 text-sm">{{ $menu->name }}</div>
                        @if($menu->description)
                        <div class="text-xs text-stone-500">{{ Str::limit($menu->description, 30) }}</div>
                        @endif
                    </td>
                    <td class="px-2 py-3 font-medium text-stone-900 tabular-nums text-sm">Rp {{ number_format($menu->price, 0, ',', '.') }}</td>
                    <td class="px-2 py-3 tabular-nums text-sm">
                        @if($menu->cost > 0)
                            <span class="text-stone-600">Rp {{ number_format($menu->cost, 0, ',', '.') }}</span>
                        @else
                            <span class="text-stone-300">—</span>
                        @endif
                    </td>
                    <td class="px-2 py-3 text-sm">
                        @if($menu->menuCategory)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-stone-100 text-stone-700 text-xs">{{ $menu->menuCategory->name }}</span>
                        @endif
                        <span class="text-stone-400 text-xs">{{ $menu->category === 'drinks' ? 'Minuman' : 'Makanan' }}</span>
                    </td>
                    <td class="px-2 py-3">
                        @php $menuAddons = $menu->addons; @endphp
                        @forelse($menuAddons as $a)
                        <span class="inline-block bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full text-xs text-amber-800 mr-1 mb-1">+{{ $a->name }}</span>
                        @empty
                        <span class="text-xs text-stone-400">-</span>
                        @endforelse
                    </td>
                    <td class="px-2 py-3">
                        <div class="flex flex-wrap gap-1">
                            @if($menu->flavors)
                            <span class="text-[10px] text-stone-500">{{ count($menu->flavors) }} rasa</span>
                            @endif
                            @if($menu->has_sugar_options)
                            <span class="text-[10px] text-stone-500">🍬</span>
                            @endif
                            @if($menu->has_temperature_options)
                            <span class="text-[10px] text-stone-500">🌡️</span>
                            @endif
                            @if($menu->has_size_options)
                            <span class="text-[10px] text-stone-500">📐 {{ count($menu->sizes ?? []) }} ukuran</span>
                            @endif
                        </div>
                    </td>
                    <td class="px-2 py-3">
                        <div class="flex gap-1">
                            <button type="button" onclick="openEditMenu({{ json_encode(['id'=>$menu->id,'name'=>$menu->name,'price'=>$menu->price,'cost'=>$menu->cost,'description'=>$menu->description,'jenis'=>$menu->category,'category_id'=>$menu->menu_category_id,'is_available'=>$menu->is_available,'has_sugar'=>(bool)$menu->has_sugar_options,'has_temp'=>(bool)$menu->has_temperature_options,'has_size'=>(bool)$menu->has_size_options,'flavors'=>$menu->flavors ? implode(', ', $menu->flavors) : '','sizes'=>$menu->sizes ?: [],'image'=>$menu->image ? Storage::url($menu->image) : '']) }})"
                                class="inline-flex items-center justify-center rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-xs font-medium px-3 py-1.5 min-h-[32px] transition-colors">
                                ✏️
                            </button>
                            <form action="{{ route('cashier.menu.update', $menu) }}" method="POST">
                                @csrf @method('PATCH')
                                <input type="hidden" name="is_available" value="{{ $menu->is_available ? 0 : 1 }}">
                                <button type="submit" class="inline-flex items-center justify-center rounded-full border {{ $menu->is_available ? 'border-stone-200 text-stone-700 hover:bg-stone-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }} text-xs font-medium px-3 py-1.5 min-h-[32px] transition-colors">
                                    {{ $menu->is_available ? 'Off' : 'On' }}
                                </button>
                            </form>
                            <form action="{{ route('cashier.menu.delete', $menu) }}" method="POST">
                                @csrf @method('DELETE')
                                <button type="button" onclick="openDeleteConfirm(this.closest('form'), '{{ addslashes($menu->name) }}')" class="inline-flex items-center justify-center rounded-full border border-red-200 text-red-600 hover:bg-red-50 text-xs font-medium px-3 py-1.5 min-h-[32px] transition-colors">
                                    🗑
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Edit Menu Modal --}}
<div id="editMenuModal" class="fixed inset-0 z-[999] hidden items-center justify-center bg-stone-900/60 p-4">
    <div class="bg-white rounded-2xl border border-stone-200 w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-stone-100">
            <h3 class="text-base font-semibold text-stone-900">Edit Menu</h3>
            <button type="button" onclick="closeEditMenu()" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 flex items-center justify-center text-stone-500 text-sm transition">✕</button>
        </div>
        <form id="editMenuForm" method="POST" enctype="multipart/form-data" class="px-6 py-5 space-y-4">
            @csrf @method('PATCH')
            <input type="hidden" name="is_available" id="editIsAvailable" value="1">
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Nama</label>
                    <input type="text" name="name" id="editName" required class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Harga (Rp)</label>
                    <input type="number" name="price" id="editPrice" required class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Modal / HPP (Rp)</label>
                    <input type="number" name="cost" id="editCost" class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Jenis</label>
                    <select name="jenis" id="editJenis" class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 focus:border-stone-900 outline-none transition min-h-[44px]">
                        <option value="drinks">☕ Minuman</option>
                        <option value="food">🍔 Makanan</option>
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Deskripsi</label>
                    <textarea name="description" id="editDescription" rows="2" class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 focus:border-stone-900 outline-none transition"></textarea>
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Rasa <span class="normal-case font-normal text-stone-400">(opsional, pisah koma)</span></label>
                    <input type="text" name="flavors" id="editFlavors" placeholder="Original, Coklat, Strawberry" class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Foto Menu</label>
                    <div class="flex items-center gap-3">
                        <img id="editImagePreview" src="" alt="" class="hidden w-14 h-14 rounded-xl object-cover border border-stone-200 flex-shrink-0">
                        <input type="file" name="image" id="editImageInput" accept="image/*" class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-700 file:mr-3 file:py-1 file:px-3 file:rounded-full file:border-0 file:bg-stone-100 file:text-stone-700 file:text-xs file:font-medium hover:file:bg-stone-200 min-h-[44px]">
                    </div>
                    <label id="editRemoveImageWrap" class="hidden items-center gap-2 cursor-pointer mt-2">
                        <input type="checkbox" name="remove_image" id="editRemoveImage" value="1" class="w-4 h-4 rounded border-stone-300 text-red-600 focus:ring-0">
                        <span class="text-sm text-red-600">Hapus foto saat ini</span>
                    </label>
                    <p class="text-xs text-stone-400 mt-1">Kosongkan jika tidak ingin mengganti foto.</p>
                </div>
            </div>
            <div id="editDrinkOptions" class="space-y-3">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider">Opsi Minuman</label>
                <div class="space-y-2">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="has_sugar_options" id="editHasSugar" value="1" class="w-5 h-5 rounded border-stone-300 theme-accent focus:ring-0">
                        <span class="text-sm text-stone-700">Pilihan Level Gula</span>
                    </label>
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="has_temperature_options" id="editHasTemp" value="1" class="w-5 h-5 rounded border-stone-300 theme-accent focus:ring-0">
                        <span class="text-sm text-stone-700">Pilihan Hot / Cold</span>
                    </label>
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="has_size_options" id="editHasSize" value="1" onchange="toggleEditSizeFields()" class="w-5 h-5 rounded border-stone-300 theme-accent focus:ring-0">
                        <span class="text-sm text-stone-700">Pilihan Ukuran</span>
                    </label>
                </div>
                <div id="editSizeFields" class="hidden border border-stone-200 rounded-xl p-4">
                    <p class="text-xs text-stone-500 mb-2">Nama ukuran dan selisih harga (0 = harga dasar)</p>
                    <div id="editSizeRows"></div>
                    <button type="button" onclick="addEditSizeRow()" class="text-sm theme-link font-medium mt-1">+ Tambah Ukuran</button>
                </div>
            </div>
            @if($categories->isNotEmpty())
            <div>
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Kategori</label>
                <div class="flex flex-wrap gap-2" id="editCategoryChips">
                    <label class="cursor-pointer" onclick="selectCatChip('editCategoryChips', this)">
                        <input type="radio" name="edit_menu_category_id" value="" class="sr-only">
                        <span class="cat-chip inline-flex items-center px-3.5 py-1.5 rounded-full border border-stone-200 text-sm text-stone-500 transition">Tanpa Kategori</span>
                    </label>
                    @foreach($categories as $cat)
                    <label class="cursor-pointer" onclick="selectCatChip('editCategoryChips', this)">
                        <input type="radio" name="edit_menu_category_id" value="{{ $cat->id }}" class="sr-only">
                        <span class="cat-chip inline-flex items-center px-3.5 py-1.5 rounded-full border border-stone-200 text-sm text-stone-700 transition">{{ $cat->name }}</span>
                    </label>
                    @endforeach
                </div>
                <input type="hidden" name="menu_category_id" id="editCategoryIdHidden" value="">
            </div>
            @endif
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeEditMenu()" class="flex-1 rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium py-2.5 min-h-[44px] transition-colors">Batal</button>
                <button type="submit" class="flex-1 rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium py-2.5 min-h-[44px] transition-colors">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Delete confirmation modal --}}
<div id="deleteConfirmModal" class="hidden fixed inset-0 z-[999] items-center justify-center bg-stone-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl border border-stone-200 p-6 w-full max-w-sm shadow-xl">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center flex-shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
            </div>
            <div>
                <h3 class="font-semibold text-stone-900">Hapus <span id="deleteItemName" class="text-red-600"></span>?</h3>
                <p class="text-xs text-stone-500 mt-0.5">Tindakan ini tidak bisa dibatalkan</p>
            </div>
        </div>
        <p class="text-sm text-stone-600 mb-3">Ketik <strong class="font-mono text-red-600">yakin</strong> untuk konfirmasi:</p>
        <input id="deleteConfirmInput" type="text" placeholder="Ketik yakin" autocomplete="off"
            class="w-full border border-stone-200 rounded-xl px-3 py-2.5 text-sm focus:border-red-400 focus:ring-1 focus:ring-red-400 outline-none mb-4 transition">
        <div class="flex gap-2">
            <button type="button" onclick="closeDeleteConfirm()" class="flex-1 rounded-full border border-stone-200 text-stone-700 text-sm font-medium py-2.5 hover:bg-stone-50 transition-colors">Batal</button>
            <button id="deleteConfirmBtn" type="button" onclick="submitDeleteConfirm()" disabled
                class="flex-1 rounded-full text-sm font-medium py-2.5 transition-colors border border-stone-200 text-stone-300 cursor-not-allowed">Hapus</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function selectCatChip(containerId, clickedLabel) {
    const container = document.getElementById(containerId);
    container.querySelectorAll('.cat-chip').forEach(span => {
        span.classList.remove('border-stone-900', 'bg-stone-900', 'text-white');
        span.classList.add('border-stone-200', 'text-stone-700');
    });
    const span = clickedLabel.querySelector('.cat-chip');
    span.classList.add('border-stone-900', 'bg-stone-900', 'text-white');
    span.classList.remove('border-stone-200', 'text-stone-700');
    // sync hidden field for edit modal
    if (containerId === 'editCategoryChips') {
        const val = clickedLabel.querySelector('input').value;
        const hidden = document.getElementById('editCategoryIdHidden');
        if (hidden) hidden.value = val;
    }
}

function toggleDrinkOptions(val) {
    var isDrink = val === 'drinks';
    document.getElementById('drinkOptions').style.display = isDrink ? '' : 'none';
    if (!isDrink) {
        document.querySelector('input[name="has_sugar_options"]').checked = false;
        document.querySelector('input[name="has_temperature_options"]').checked = false;
        document.getElementById('hasSizeOptions').checked = false;
        document.getElementById('sizeFields').classList.add('hidden');
    }
}

function openEditMenu(data) {
    document.getElementById('editMenuForm').action = '{{ route("cashier.menu.update", 0) }}'.replace('/0', '/' + data.id);
    document.getElementById('editName').value = data.name;
    document.getElementById('editPrice').value = data.price;
    document.getElementById('editCost').value = data.cost || '';
    document.getElementById('editDescription').value = data.description || '';
    document.getElementById('editFlavors').value = data.flavors || '';
    document.getElementById('editJenis').value = data.jenis;
    document.getElementById('editIsAvailable').value = data.is_available ? 1 : 0;

    // Current image preview + remove option
    var imgPreview = document.getElementById('editImagePreview');
    var removeWrap = document.getElementById('editRemoveImageWrap');
    var removeChk = document.getElementById('editRemoveImage');
    var fileInput = document.getElementById('editImageInput');
    fileInput.value = '';
    removeChk.checked = false;
    if (data.image) {
        imgPreview.src = data.image;
        imgPreview.classList.remove('hidden');
        removeWrap.classList.remove('hidden');
        removeWrap.classList.add('flex');
    } else {
        imgPreview.src = '';
        imgPreview.classList.add('hidden');
        removeWrap.classList.add('hidden');
        removeWrap.classList.remove('flex');
    }

    // Drink options
    var isDrink = data.jenis === 'drinks';
    document.getElementById('editDrinkOptions').style.display = isDrink ? '' : 'none';
    document.getElementById('editHasSugar').checked = !!data.has_sugar;
    document.getElementById('editHasTemp').checked = !!data.has_temp;
    document.getElementById('editHasSize').checked = !!data.has_size;

    // Size rows
    var sizeRows = document.getElementById('editSizeRows');
    sizeRows.innerHTML = '';
    if (data.has_size && data.sizes && data.sizes.length) {
        data.sizes.forEach(function(s) { appendEditSizeRow(s.name, s.price_diff || 0); });
    }
    document.getElementById('editSizeFields').classList.toggle('hidden', !data.has_size);

    // Category chips
    const catId = String(data.category_id ?? '');
    const container = document.getElementById('editCategoryChips');
    if (container) {
        container.querySelectorAll('label').forEach(function(label) {
            const input = label.querySelector('input');
            const span = label.querySelector('.cat-chip');
            const isSelected = String(input.value) === catId;
            span.classList.toggle('border-stone-900', isSelected);
            span.classList.toggle('bg-stone-900', isSelected);
            span.classList.toggle('text-white', isSelected);
            span.classList.toggle('border-stone-200', !isSelected);
            span.classList.toggle('text-stone-700', !isSelected);
        });
        const hidden = document.getElementById('editCategoryIdHidden');
        if (hidden) hidden.value = catId;
    }

    document.getElementById('editMenuModal').classList.remove('hidden');
    document.getElementById('editMenuModal').classList.add('flex');
}

// Picking a new file and "remove" are mutually exclusive
document.getElementById('editImageInput').addEventListener('change', function() {
    if (this.value) document.getElementById('editRemoveImage').checked = false;
});
document.getElementById('editRemoveImage').addEventListener('change', function() {
    if (this.checked) document.getElementById('editImageInput').value = '';
});

// Show/hide drink options when jenis changes in edit modal
document.getElementById('editJenis').addEventListener('change', function() {
    var isDrink = this.value === 'drinks';
    document.getElementById('editDrinkOptions').style.display = isDrink ? '' : 'none';
    if (!isDrink) {
        document.getElementById('editHasSugar').checked = false;
        document.getElementById('editHasTemp').checked = false;
        document.getElementById('editHasSize').checked = false;
        document.getElementById('editSizeFields').classList.add('hidden');
    }
});

function toggleEditSizeFields() {
    var checked = document.getElementById('editHasSize').checked;
    document.getElementById('editSizeFields').classList.toggle('hidden', !checked);
    if (checked && document.getElementById('editSizeRows').children.length === 0) {
        appendEditSizeRow('', 0);
    }
}

function appendEditSizeRow(name, price) {
    var div = document.createElement('div');
    div.className = 'flex gap-2 mb-2 edit-size-row';
    div.innerHTML = '<input type="text" name="size_name[]" value="' + (name || '') + '" placeholder="Reguler" class="flex-[2] min-w-0 border border-stone-200 rounded-xl px-3 py-2 text-sm text-stone-900 placeholder-stone-400 focus:border-stone-900 outline-none min-h-[40px]">'
        + '<input type="number" name="size_price[]" value="' + (price || 0) + '" placeholder="Selisih harga" min="0" class="flex-1 min-w-0 border border-stone-200 rounded-xl px-3 py-2 text-sm text-stone-900 focus:border-stone-900 outline-none min-h-[40px]">'
        + '<button type="button" onclick="this.closest(\'.edit-size-row\').remove()" class="text-red-400 hover:text-red-600 px-2 text-sm shrink-0">✕</button>';
    document.getElementById('editSizeRows').appendChild(div);
}

function addEditSizeRow() { appendEditSizeRow('', 0); }

function closeEditMenu() {
    document.getElementById('editMenuModal').classList.add('hidden');
    document.getElementById('editMenuModal').classList.remove('flex');
}

function toggleSizeFields() {
    const checked = document.getElementById('hasSizeOptions').checked;
    document.getElementById('sizeFields').classList.toggle('hidden', !checked);
}

function addSizeRow() {
    const div = document.createElement('div');
    div.className = 'flex gap-2 mb-2 size-row';
    div.innerHTML = '<input type="text" name="size_name[]" placeholder="Large" class="flex-[2] min-w-0 border border-stone-200 rounded-xl px-3 py-2 text-sm text-stone-900 placeholder-stone-400 focus:border-stone-900 outline-none min-h-[40px]"><input type="number" name="size_price[]" placeholder="Selisih harga" min="0" value="0" class="flex-1 min-w-0 border border-stone-200 rounded-xl px-3 py-2 text-sm text-stone-900 placeholder-stone-400 focus:border-stone-900 outline-none min-h-[40px]"><button type="button" onclick="this.closest(\'.size-row\').remove()" class="text-red-400 hover:text-red-600 px-2 text-sm shrink-0">✕</button>';
    document.getElementById('sizeRows').appendChild(div);
}

function addAddonField() {
    const div = document.createElement('div');
    div.className = 'flex gap-2 mb-2 addon-row';
    div.innerHTML = '<input type="text" name="addon_name[]" placeholder="Nama add-on" class="flex-[2] border border-stone-200 rounded-xl px-4 py-2.5 text-sm text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]"><input type="number" name="addon_price[]" placeholder="Harga" min="0" class="flex-1 border border-stone-200 rounded-xl px-4 py-2.5 text-sm text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]"><button type="button" onclick="this.closest(\'.addon-row\').remove()" class="text-red-500 hover:bg-red-50 rounded-lg px-2 text-sm">✕</button>';
    document.getElementById('addonFields').appendChild(div);
}

// Delete confirmation
var _deleteForm = null;
function openDeleteConfirm(form, name) {
    _deleteForm = form;
    document.getElementById('deleteItemName').textContent = name;
    document.getElementById('deleteConfirmInput').value = '';
    document.getElementById('deleteConfirmBtn').disabled = true;
    var modal = document.getElementById('deleteConfirmModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    setTimeout(function() { document.getElementById('deleteConfirmInput').focus(); }, 80);
}
function closeDeleteConfirm() {
    document.getElementById('deleteConfirmModal').classList.add('hidden');
    document.getElementById('deleteConfirmModal').classList.remove('flex');
    _deleteForm = null;
}
function submitDeleteConfirm() {
    if (_deleteForm) _deleteForm.submit();
}
document.getElementById('deleteConfirmInput').addEventListener('input', function() {
    var valid = this.value === 'yakin';
    var btn = document.getElementById('deleteConfirmBtn');
    btn.disabled = !valid;
    btn.classList.toggle('border-stone-200', !valid);
    btn.classList.toggle('text-stone-300', !valid);
    btn.classList.toggle('cursor-not-allowed', !valid);
    btn.classList.toggle('bg-stone-900', valid);
    btn.classList.toggle('border-stone-900', valid);
    btn.classList.toggle('text-white', valid);
    btn.classList.toggle('cursor-pointer', valid);
});
document.getElementById('deleteConfirmModal').addEventListener('click', function(e) {
    if (e.target === this) closeDeleteConfirm();
});
</script>
@endpush
@endsection

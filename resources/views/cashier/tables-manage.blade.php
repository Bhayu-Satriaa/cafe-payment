@php $activeMenu = 'tables'; @endphp
@extends('layouts.admin')

@section('title', 'Kelola Meja')
@section('header', 'Kelola Meja')
@section('subtitle', 'Tambah, hapus, dan cetak QR meja')

@php $tables = $tables ?? collect(); @endphp

@section('content')
<div class="bg-white border border-stone-200 rounded-2xl p-6 mb-5">
    <h3 class="text-base font-semibold text-stone-900 mb-4">Tambah Meja</h3>
    @if($errors->any())
        <div class="mb-4 bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif
    <form action="{{ route('cashier.tables.store') }}" method="POST" class="flex gap-2 items-end flex-wrap">
        @csrf
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Kode Meja</label>
            <input type="text" name="code" value="{{ old('code') }}" required placeholder="01" class="border @error('code') border-red-400 @else border-stone-200 @enderror rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px] w-[120px]">
        </div>
        <div class="flex-1 min-w-[140px]">
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama (opsional)</label>
            <input type="text" name="name" value="{{ old('name') }}" placeholder="Meja VIP" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
        </div>
        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-6 py-3 min-h-[44px] transition-colors">
            + Tambah
        </button>
    </form>
</div>

<div class="bg-white border border-stone-200 rounded-2xl p-6">
    <div class="flex items-center justify-between mb-4 gap-3 flex-wrap">
        <h3 class="text-base font-semibold text-stone-900">Daftar Meja</h3>
        @if($tables->count())
        <a href="{{ route('qr.all') }}" target="_blank"
            class="inline-flex items-center gap-1.5 rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-xs font-medium px-4 py-2 min-h-[36px] transition-colors">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak Semua QR
        </a>
        @endif
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3">
        @forelse($tables as $table)
        <div class="border border-stone-200 rounded-xl p-3 sm:p-4 group flex items-center gap-3 sm:block sm:text-center">
            <div class="flex-1 min-w-0 sm:mb-3">
                <div class="text-2xl font-light text-stone-900 tracking-tight truncate">{{ $table->code }}</div>
                <div class="text-xs text-stone-500 mt-0.5 truncate">{{ $table->name ?? '-' }}</div>
            </div>
            <div class="flex gap-1.5 shrink-0 sm:w-full">
                <button type="button"
                    onclick="openQrModal('{{ $table->code }}', '{{ addslashes($table->name ?? 'Meja '.$table->code) }}')"
                    class="inline-flex items-center justify-center rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-xs font-medium px-3 py-2.5 min-h-[40px] sm:flex-1 transition-colors">
                    QR
                </button>
                <button type="button" onclick="editTable({{ $table->id }}, '{{ $table->code }}', '{{ $table->name }}')" class="inline-flex items-center justify-center rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-xs font-medium px-3 py-2.5 min-h-[40px] sm:flex-1 transition-colors">
                    ✏️
                </button>
                <form action="{{ route('cashier.tables.delete', $table) }}" method="POST" class="sm:flex-1">
                    @csrf @method('DELETE')
                    <button type="button" onclick="openDeleteConfirm(this.closest('form'), '{{ addslashes($table->name ?? 'Meja '.$table->code) }}')" class="w-full rounded-full border border-red-200 text-red-600 hover:bg-red-50 text-xs font-medium px-3 py-2.5 min-h-[40px] transition-colors">
                        🗑
                    </button>
                </form>
            </div>
        </div>
        @empty
        <div class="col-span-full text-center py-12 text-stone-500">
            <p>Belum ada meja</p>
        </div>
        @endforelse
    </div>
</div>

{{-- QR Preview Modal --}}
<div id="qrModal" class="fixed inset-0 z-[999] hidden items-center justify-center bg-stone-900/60 p-4">
    <div class="bg-white rounded-2xl border border-stone-200 w-full max-w-3xl max-h-[90vh] overflow-y-auto">
        {{-- Modal header --}}
        <div class="flex items-center justify-between px-6 py-4 border-b border-stone-100">
            <div>
                <div class="font-semibold text-stone-900 text-base">QR Code — <span id="qrModalTitle"></span></div>
                <div class="text-xs text-stone-400 mt-0.5">Pilih tema dan ukuran, lalu print</div>
            </div>
            <button onclick="closeQrModal()" class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-stone-100 text-stone-500 text-lg transition">✕</button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-0 divide-y md:divide-y-0 md:divide-x divide-stone-100">

            {{-- Left: info + actions --}}
            <div class="p-5 flex flex-col gap-4">
                <div class="rounded-xl bg-stone-50 border border-stone-100 p-4 text-sm text-stone-600 leading-relaxed">
                    Desain QR mengikuti pengaturan global di
                    <a href="{{ route('owner.settings') }}" class="font-semibold text-stone-900 underline underline-offset-2">Pengaturan Cafe</a>.
                    Ubah tema dan ukuran di sana untuk diterapkan ke semua meja sekaligus.
                </div>

                <div class="flex flex-col gap-2">
                    <a id="qrOpenLink" href="#" target="_blank"
                        class="inline-flex items-center justify-center gap-2 rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-3 transition">
                        🖨️ Buka &amp; Print
                    </a>
                    <a href="{{ route('owner.settings') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-full border border-stone-200 hover:bg-stone-50 text-stone-700 text-sm font-medium px-5 py-3 transition">
                        ⚙️ Ubah Desain QR
                    </a>
                </div>
            </div>

            {{-- Right: preview --}}
            <div class="p-5 flex flex-col items-center justify-start gap-3">
                <div class="text-xs font-semibold text-stone-400 uppercase tracking-wider self-start">Preview</div>
                <div id="qrPreviewWrap" class="w-full overflow-hidden rounded-xl bg-stone-50 border border-stone-100 flex items-start justify-center" style="height:360px">
                    <iframe id="qrPreviewFrame"
                        style="border:none; transform-origin: top center; pointer-events:none;"
                        scrolling="no"></iframe>
                </div>
                <div class="text-[11px] text-stone-400">Preview desain yang akan diprint</div>
            </div>

        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div id="editModal" class="fixed inset-0 z-[999] hidden items-center justify-center bg-stone-900/50 p-4">
    <div class="bg-white rounded-2xl border border-stone-200 p-6 max-w-[400px] w-full">
        <h3 class="text-base font-semibold text-stone-900 mb-4">Edit Meja</h3>
        <form id="editForm" method="POST">
            @csrf @method('PATCH')
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Kode Meja</label>
                <input type="text" name="code" id="editCode" required class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div class="mb-5">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama (opsional)</label>
                <input type="text" name="name" id="editName" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div class="flex gap-2">
                <button type="button" onclick="closeModal()" class="flex-1 rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Batal</button>
                <button type="submit" class="flex-1 rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Simpan</button>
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
// QR size dimensions (must match CSS in qrcode.blade.php)
var sizeWidths  = { compact: 300, standard: 360, tall: 320, banner: 500 };
var sizeHeights = { compact: 390, standard: 510, tall: 620, banner: 300 };

// Read global QR settings saved by owner
var ownerQrSize = '{{ $themeOwner?->qr_size ?? "standard" }}';

function openQrModal(code, name) {
    document.getElementById('qrModalTitle').textContent = name;

    var url = '/qr/' + code;
    document.getElementById('qrOpenLink').href = url;

    var frame = document.getElementById('qrPreviewFrame');
    var wrap  = document.getElementById('qrPreviewWrap');
    var naturalW = sizeWidths[ownerQrSize]  || 380;
    var naturalH = sizeHeights[ownerQrSize] || 500;
    var wrapW    = wrap.clientWidth || 280;
    var scale    = Math.min((wrapW - 24) / naturalW, 340 / naturalH, 1);

    frame.style.width     = naturalW + 'px';
    frame.style.height    = naturalH + 'px';
    frame.style.transform = 'scale(' + scale + ')';
    wrap.style.height     = Math.ceil(naturalH * scale + 16) + 'px';
    frame.src = url + '?embed=1';

    var modal = document.getElementById('qrModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeQrModal() {
    var modal = document.getElementById('qrModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.getElementById('qrPreviewFrame').src = '';
}

document.getElementById('qrModal').addEventListener('click', function(e) {
    if (e.target === this) closeQrModal();
});

// Edit table modal
function editTable(id, code, name) {
    document.getElementById('editForm').action = '{{ route("cashier.tables.update", 0) }}'.replace('/0', '/' + id);
    document.getElementById('editCode').value = code;
    document.getElementById('editName').value = name || '';
    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('editModal').classList.add('flex');
}
function closeModal() {
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
}
document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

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

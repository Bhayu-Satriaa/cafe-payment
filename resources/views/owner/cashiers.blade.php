@php $activeMenu = 'cashiers'; @endphp
@extends('layouts.admin')

@section('title', 'Manajemen Kasir')
@section('header', 'Manajemen Kasir')
@section('subtitle', 'Kelola akun kasir toko')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-[400px_1fr] gap-5">
    <div class="bg-white border border-stone-200 rounded-2xl p-6 h-fit">
        <h3 class="text-base font-semibold text-stone-900 mb-5">Tambah Karyawan</h3>

        <form method="POST" action="{{ route('owner.cashiers.store') }}">
            @csrf
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama" required class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>

            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="email@contoh.com" required class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>

            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Role</label>
                <select name="role" id="createRole" onchange="toggleStationField('create')" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    <option value="cashier">🛒 Kasir</option>
                    <option value="kitchen">🍳 Dapur</option>
                </select>
            </div>

            <div id="createStationField" class="mb-4 hidden">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Stasiun</label>
                <select name="station" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    <option value="all">Semua (Helper)</option>
                    <option value="bar">☕ Bar (Minuman)</option>
                    <option value="kitchen">🍳 Dapur (Makanan)</option>
                </select>
            </div>

            <div class="mb-6">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Password</label>
                <input type="password" name="password" placeholder="Min. 8 karakter" required class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>

            <button type="submit" class="w-full inline-flex items-center justify-center rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-3 min-h-[44px] transition-colors">
                Tambah Karyawan
            </button>
        </form>
    </div>

    <div class="bg-white border border-stone-200 rounded-2xl p-6">
        <h3 class="text-base font-semibold text-stone-900 mb-4">Daftar Karyawan</h3>
        <div class="overflow-x-auto -mx-2">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-stone-200">
                        <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Nama</th>
                        <th class="hidden sm:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Email</th>
                        <th class="hidden sm:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Role</th>
                        <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Status</th>
                        <th class="hidden md:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Login Terakhir</th>
                        <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cashiers as $user)
                        <tr class="border-b border-stone-100">
                            <td class="px-2 py-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-full bg-stone-900 flex items-center justify-center text-white text-sm font-semibold shrink-0">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <span class="text-stone-900 font-medium">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td class="hidden sm:table-cell px-2 py-3 text-stone-600 text-sm">{{ $user->email }}</td>
                            <td class="hidden sm:table-cell px-2 py-3 text-stone-600 text-sm">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $user->role === 'kitchen' ? 'bg-amber-50 text-amber-700' : 'bg-stone-100 text-stone-700' }}">
                                    {{ $user->role === 'kitchen' ? '🍳 Dapur' : '🛒 Kasir' }}
                                </span>
                                @if($user->role === 'kitchen' && $user->station)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 ml-1">
                                        {{ $user->station_label }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-2 py-3">
                                @if($user->is_active ?? true)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Aktif</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700">Nonaktif</span>
                                @endif
                            </td>
                            <td class="hidden md:table-cell px-2 py-3 text-stone-600 text-sm">
                                @if($user->last_login_at)
                                    {{ \Carbon\Carbon::parse($user->last_login_at)->diffForHumans() }}
                                @else
                                    <span class="text-stone-400">Belum pernah</span>
                                @endif
                            </td>
                            <td class="px-2 py-3">
                                <div class="flex gap-1.5 flex-wrap">
                                    <button onclick="openEditModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->email }}', '{{ $user->role }}', '{{ $user->station }}')" class="inline-flex items-center justify-center rounded-full border theme-link text-xs font-medium px-3 py-1.5 min-h-[36px] transition-colors" style="border-color:rgba(var(--theme-r),var(--theme-g),var(--theme-b),.3);background:rgba(var(--theme-r),var(--theme-g),var(--theme-b),.06)">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('owner.cashiers.toggle', $user->id) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex items-center justify-center rounded-full text-xs font-medium px-3 py-1.5 min-h-[36px] transition-colors {{ ($user->is_active ?? true) ? 'border border-red-200 text-red-600 hover:bg-red-50' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}">
                                            {{ ($user->is_active ?? true) ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <button onclick="openResetModal({{ $user->id }}, '{{ addslashes($user->name) }}')" class="inline-flex items-center justify-center rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-xs font-medium px-3 py-1.5 min-h-[36px] transition-colors">
                                        Reset Password
                                    </button>
                                    @if(!($user->is_active ?? true))
                                    <form method="POST" action="{{ route('owner.cashiers.destroy', $user->id) }}" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="button" onclick="openDeleteCashierModal(this.closest('form'), '{{ addslashes($user->name) }}')"
                                            class="inline-flex items-center justify-center rounded-full border border-red-200 text-red-600 hover:bg-red-50 text-xs font-medium px-3 py-1.5 min-h-[36px] transition-colors">
                                            Hapus
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-2 text-center text-stone-500">Belum ada karyawan</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="editModal" class="fixed inset-0 z-[999] hidden items-center justify-center bg-stone-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl border border-stone-200 p-7 max-w-[460px] w-full">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-base font-semibold text-stone-900">Edit Karyawan</h3>
            <button onclick="closeEditModal()" class="w-8 h-8 rounded-lg hover:bg-stone-100 flex items-center justify-center text-stone-500 text-xl leading-none">&times;</button>
        </div>
        <form id="editForm" method="POST" action="">
            @csrf
            @method('PATCH')
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama Lengkap</label>
                <input type="text" id="editName" name="name" required class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Email</label>
                <input type="email" id="editEmail" name="email" required class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div class="mb-6">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Role</label>
                <select id="editRole" name="role" onchange="toggleStationField('edit')" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    <option value="cashier">🛒 Kasir</option>
                    <option value="kitchen">🍳 Dapur</option>
                </select>
            </div>
            <div id="editStationField" class="mb-6 hidden">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Stasiun</label>
                <select id="editStation" name="station" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    <option value="all">Semua (Helper)</option>
                    <option value="bar">☕ Bar (Minuman)</option>
                    <option value="kitchen">🍳 Dapur (Makanan)</option>
                </select>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeEditModal()" class="inline-flex items-center justify-center rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Batal</button>
                <button type="submit" class="inline-flex items-center justify-center rounded-full theme-btn text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div id="resetModal" class="fixed inset-0 z-[999] hidden items-center justify-center bg-stone-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl border border-stone-200 p-7 max-w-[420px] w-full">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-base font-semibold text-stone-900">Reset Password</h3>
            <button onclick="closeResetModal()" class="w-8 h-8 rounded-lg hover:bg-stone-100 flex items-center justify-center text-stone-500 text-xl leading-none">&times;</button>
        </div>
        <p class="text-stone-500 text-sm mb-4">Reset password untuk <strong id="modalCashierName" class="text-stone-900">-</strong></p>
        <form id="resetForm" method="POST" action="">
            @csrf
            @method('PUT')
            <div class="mb-5">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Password Baru</label>
                <input type="password" name="password" placeholder="Min. 8 karakter" required class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <button type="submit" class="w-full inline-flex items-center justify-center rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-3 min-h-[44px] transition-colors">
                Simpan Password Baru
            </button>
        </form>
    </div>
</div>

{{-- Delete cashier confirmation modal --}}
<div id="deleteCashierModal" class="hidden fixed inset-0 z-[999] items-center justify-center bg-stone-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl border border-stone-200 p-6 max-w-sm w-full shadow-xl">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center flex-shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
            </div>
            <div>
                <h3 class="font-semibold text-stone-900">Hapus <span id="deleteCashierName" class="text-red-600"></span>?</h3>
                <p class="text-xs text-stone-500 mt-0.5">Akun ini akan dihapus permanen</p>
            </div>
        </div>
        <p class="text-sm text-stone-600 mb-3">Ketik <strong class="font-mono text-red-600">yakin</strong> untuk konfirmasi:</p>
        <input id="deleteCashierInput" type="text" placeholder="Ketik yakin" autocomplete="off"
            class="w-full border border-stone-200 rounded-xl px-3 py-2.5 text-sm focus:border-red-400 focus:ring-1 focus:ring-red-400 outline-none mb-4 transition">
        <div class="flex gap-2">
            <button type="button" onclick="closeDeleteCashierModal()" class="flex-1 rounded-full border border-stone-200 text-stone-700 text-sm font-medium py-2.5 hover:bg-stone-50 transition-colors">Batal</button>
            <button id="deleteCashierBtn" type="button" onclick="submitDeleteCashier()" disabled
                class="flex-1 rounded-full text-sm font-medium py-2.5 transition-colors border border-stone-200 text-stone-300 cursor-not-allowed">Hapus</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleStationField(prefix) {
    var roleSelect = document.getElementById(prefix + 'Role');
    var stationField = document.getElementById(prefix + 'StationField');
    if (roleSelect && stationField) {
        if (roleSelect.value === 'kitchen') {
            stationField.classList.remove('hidden');
        } else {
            stationField.classList.add('hidden');
        }
    }
}

function openEditModal(id, name, email, role, station) {
    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('editModal').classList.add('flex');
    document.getElementById('editName').value = name;
    document.getElementById('editEmail').value = email;
    document.getElementById('editRole').value = role;
    document.getElementById('editForm').action = '{{ route("owner.cashiers.update", 0) }}'.replace('/0', '/' + id);
    if (station) {
        document.getElementById('editStation').value = station;
    }
    toggleStationField('edit');
}
function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
}

function openResetModal(id, name) {
    document.getElementById('resetModal').classList.remove('hidden');
    document.getElementById('resetModal').classList.add('flex');
    document.getElementById('modalCashierName').textContent = name;
    document.getElementById('resetForm').action = '{{ route("owner.cashiers.reset-password", 0) }}'.replace('/0', '/' + id);
}
function closeResetModal() {
    document.getElementById('resetModal').classList.add('hidden');
    document.getElementById('resetModal').classList.remove('flex');
}

document.getElementById('editModal').addEventListener('click', function(e) { if (e.target === this) closeEditModal(); });
document.getElementById('resetModal').addEventListener('click', function(e) { if (e.target === this) closeResetModal(); });

var _deleteCashierForm = null;
function openDeleteCashierModal(form, name) {
    _deleteCashierForm = form;
    document.getElementById('deleteCashierName').textContent = name;
    document.getElementById('deleteCashierInput').value = '';
    document.getElementById('deleteCashierBtn').disabled = true;
    var modal = document.getElementById('deleteCashierModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    setTimeout(function() { document.getElementById('deleteCashierInput').focus(); }, 80);
}
function closeDeleteCashierModal() {
    document.getElementById('deleteCashierModal').classList.add('hidden');
    document.getElementById('deleteCashierModal').classList.remove('flex');
    _deleteCashierForm = null;
}
function submitDeleteCashier() {
    if (_deleteCashierForm) _deleteCashierForm.submit();
}
document.getElementById('deleteCashierInput').addEventListener('input', function() {
    var valid = this.value === 'yakin';
    var btn = document.getElementById('deleteCashierBtn');
    btn.disabled = !valid;
    btn.classList.toggle('border-stone-200', !valid);
    btn.classList.toggle('text-stone-300', !valid);
    btn.classList.toggle('cursor-not-allowed', !valid);
    btn.classList.toggle('bg-stone-900', valid);
    btn.classList.toggle('border-stone-900', valid);
    btn.classList.toggle('text-white', valid);
    btn.classList.toggle('cursor-pointer', valid);
});
document.getElementById('deleteCashierModal').addEventListener('click', function(e) {
    if (e.target === this) closeDeleteCashierModal();
});
</script>
@endpush
@endsection

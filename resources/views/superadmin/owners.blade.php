@php $activeMenu = 'owners'; @endphp

@extends('layouts.admin')

@section('header', 'Kelola Pemilik')

@section('content')

@if(session('success'))
<div class="mb-4 px-4 py-3 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-sm">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">{{ session('error') }}</div>
@endif

@if($owner)
{{-- Owner exists — show info card --}}
<div class="mb-5">
    <h1 class="text-xl font-semibold text-stone-900">Pemilik Restoran</h1>
    <p class="text-sm text-stone-500 mt-0.5">Informasi akun pemilik aktif</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-[1fr_360px] gap-5">
    <div class="bg-white border border-stone-200/70 rounded-lg p-6">
        <div class="flex items-start justify-between mb-5">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full theme-btn flex items-center justify-center text-xl font-semibold shrink-0">
                    {{ strtoupper(substr($owner->name, 0, 1)) }}
                </div>
                <div>
                    <div class="text-lg font-semibold text-stone-900">{{ $owner->name }}</div>
                    <div class="text-sm text-stone-500">{{ $owner->email }}</div>
                    @if($owner->restaurant_name)
                    <div class="text-sm theme-link font-medium mt-0.5">{{ $owner->restaurant_name }}</div>
                    @endif
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap justify-end">
                @if($owner->is_active)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Aktif</span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700">Nonaktif</span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 mb-5">
            <div class="bg-stone-50 rounded-xl p-3">
                <div class="text-xs text-stone-500 mb-1">Jumlah Kasir</div>
                <div class="text-2xl font-semibold tabular-nums text-stone-900">{{ $owner->cashiers_count }}</div>
            </div>
            <div class="bg-stone-50 rounded-xl p-3">
                <div class="text-xs text-stone-500 mb-1">Login Terakhir</div>
                <div class="text-sm font-medium text-stone-700">{{ $owner->last_login_at ? \Carbon\Carbon::parse($owner->last_login_at)->diffForHumans() : 'Belum pernah' }}</div>
            </div>
        </div>

        <div class="flex gap-2 flex-wrap">
            <button type="button" class="inline-flex items-center justify-center rounded-lg theme-btn text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors" onclick="openModal('editOwnerModal')">
                Edit Data
            </button>
            <form action="{{ route('superadmin.owner.toggle', $owner) }}" method="POST" class="inline">
                @csrf
                @method('PATCH')
                <button type="submit" class="inline-flex items-center justify-center rounded-lg text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors {{ $owner->is_active ? 'border border-red-200 text-red-600 hover:bg-red-50' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}" onclick="return confirm('{{ $owner->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $owner->name }}?')">
                    {{ $owner->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
            </form>
            <button type="button" class="inline-flex items-center justify-center rounded-lg border border-stone-200/70 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors" onclick="openModal('resetOwnerModal')">
                Reset Password
            </button>
        </div>
    </div>

    <div class="space-y-4">
        <div class="bg-white border border-stone-200/70 rounded-lg p-6">
            <h3 class="text-base font-semibold text-stone-900 mb-1">Restoran</h3>
            <p class="text-sm text-stone-500 mb-4">Informasi nama restoran yang dikelola</p>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between py-2 border-b border-stone-100">
                    <span class="text-stone-500">Nama Restoran</span>
                    <span class="font-medium text-stone-900">{{ $owner->restaurant_name ?: '-' }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-stone-100">
                    <span class="text-stone-500">Tema Warna</span>
                    @if($owner->theme_color)
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 rounded-full border border-stone-200/70" style="background:{{ $owner->theme_color }}"></div>
                        <span class="font-mono text-xs text-stone-600">{{ $owner->theme_color }}</span>
                    </div>
                    @else
                    <span class="text-stone-400">-</span>
                    @endif
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-stone-500">Bergabung</span>
                    <span class="text-stone-700">{{ $owner->created_at->format('d M Y') }}</span>
                </div>
            </div>
        </div>

        {{-- QRIS Status --}}
        <div class="bg-white border border-stone-200/70 rounded-lg p-6">
            <h3 class="text-base font-semibold text-stone-900 mb-1">Status QRIS</h3>
            <p class="text-sm text-stone-500 mb-4">QRIS aktif untuk pembayaran pelanggan</p>
            @if($qris)
            <div class="flex items-center gap-4 mb-3">
                <div class="w-16 h-16 rounded-xl overflow-hidden border border-stone-200/70 bg-stone-50 flex items-center justify-center shrink-0">
                    <img src="{{ asset('storage/' . $qris->image_path) }}" alt="QRIS" class="max-w-full max-h-full object-contain">
                </div>
                <div class="min-w-0">
                    <div class="font-semibold text-stone-900 truncate">{{ $qris->merchant_name }}</div>
                    @if($qris->merchant_city)<div class="text-xs text-stone-500">{{ $qris->merchant_city }}</div>@endif
                    <div class="flex items-center gap-1.5 mt-1">
                        @if($qris->payload)
                        <span class="inline-flex items-center gap-1 text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">✓ QR terbaca</span>
                        @else
                        <span class="inline-flex items-center gap-1 text-xs text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">⚠ QR tidak terbaca</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="text-xs text-stone-400 border-t border-stone-100 pt-2">
                Diperbarui: {{ \Carbon\Carbon::parse($qris->updated_at)->format('d/m/Y H:i') }}
            </div>
            @else
            <div class="text-center py-6 text-stone-400">
                <div class="text-3xl mb-2 opacity-30">🔲</div>
                <p class="text-sm">Belum ada QRIS diunggah</p>
            </div>
            @endif
        </div>
    </div>
</div>

{{-- Edit Owner Modal --}}
<div class="fixed inset-0 z-[200] hidden items-center justify-center p-4 bg-stone-900/50 backdrop-blur-sm" id="editOwnerModal">
    <div class="bg-white rounded-lg border border-stone-200/70 max-w-[460px] w-full p-7">
        <div class="flex items-center justify-between mb-5">
            <div class="text-base font-semibold text-stone-900">Edit Data Owner</div>
            <button type="button" class="w-8 h-8 rounded-lg hover:bg-stone-100 flex items-center justify-center text-stone-500 text-xl leading-none" onclick="closeModal('editOwnerModal')">&times;</button>
        </div>
        <form action="{{ route('superadmin.owner.update', $owner) }}" method="POST">
            @csrf
            @method('PATCH')
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama</label>
                <input type="text" name="name" value="{{ old('name', $owner->name) }}" required class="w-full border border-stone-200/70 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Email</label>
                <input type="email" name="email" value="{{ old('email', $owner->email) }}" required class="w-full border border-stone-200/70 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div class="mb-6">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama Restoran</label>
                <input type="text" name="restaurant_name" value="{{ old('restaurant_name', $owner->restaurant_name) }}" placeholder="Opsional" class="w-full border border-stone-200/70 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="inline-flex items-center justify-center rounded-lg border border-stone-200/70 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors" onclick="closeModal('editOwnerModal')">Batal</button>
                <button type="submit" class="inline-flex items-center justify-center rounded-lg theme-btn text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Reset Password Modal --}}
<div class="fixed inset-0 z-[200] hidden items-center justify-center p-4 bg-stone-900/50 backdrop-blur-sm" id="resetOwnerModal">
    <div class="bg-white rounded-lg border border-stone-200/70 max-w-[460px] w-full p-7">
        <div class="flex items-center justify-between mb-4">
            <div class="text-base font-semibold text-stone-900">Reset Password</div>
            <button type="button" class="w-8 h-8 rounded-lg hover:bg-stone-100 flex items-center justify-center text-stone-500 text-xl leading-none" onclick="closeModal('resetOwnerModal')">&times;</button>
        </div>
        <form action="{{ route('superadmin.owner.reset-password', $owner) }}" method="POST">
            @csrf
            <p class="text-stone-500 mb-4 text-sm">Reset password untuk <strong class="text-stone-900">{{ $owner->name }}</strong></p>
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Password Baru</label>
                <input type="password" name="password" required minlength="8" placeholder="Min. 8 karakter" class="w-full border border-stone-200/70 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="inline-flex items-center justify-center rounded-lg border border-stone-200/70 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors" onclick="closeModal('resetOwnerModal')">Batal</button>
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Reset Password</button>
            </div>
        </form>
    </div>
</div>

@else
{{-- No owner — show create form --}}
<div class="mb-5">
    <h1 class="text-xl font-semibold text-stone-900">Buat Akun Pemilik</h1>
    <p class="text-sm text-stone-500 mt-0.5">Belum ada pemilik restoran. Buat akun owner terlebih dahulu.</p>
</div>

<div class="max-w-[480px]">
    <div class="bg-white border border-stone-200/70 rounded-lg p-6">
        <form action="{{ route('superadmin.owner.store') }}" method="POST">
            @csrf
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama owner" class="w-full border border-stone-200/70 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="email@contoh.com" class="w-full border border-stone-200/70 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <div class="mb-6">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Password</label>
                <input type="password" name="password" required minlength="8" placeholder="Min. 8 karakter" class="w-full border border-stone-200/70 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>
            <button type="submit" class="w-full inline-flex items-center justify-center rounded-lg theme-btn text-sm font-medium px-5 py-3 min-h-[44px] transition-colors">
                Buat Akun Owner
            </button>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
function openModal(id) {
    document.getElementById(id).classList.remove('hidden');
    document.getElementById(id).classList.add('flex');
}
function closeModal(id) {
    document.getElementById(id).classList.add('hidden');
    document.getElementById(id).classList.remove('flex');
}
document.querySelectorAll('[id$="Modal"]').forEach(function(el) {
    el.addEventListener('click', function(e) { if (e.target === this) closeModal(this.id); });
});
</script>
@endpush
@endsection

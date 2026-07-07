@php $activeMenu = 'profile'; @endphp
@extends('layouts.admin')

@section('title', 'Profil Akun')
@section('header', 'Profil Akun')
@section('subtitle', 'Ubah nama, email, dan password akun kamu')

@section('content')
<div class="max-w-lg space-y-5">

    {{-- Account info --}}
    <div class="bg-white border border-stone-200/70 rounded-lg p-6">
        <h3 class="text-base font-semibold text-stone-900 mb-5 flex items-center gap-2">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="text-stone-400"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Informasi Akun
        </h3>

        <form action="{{ route('profile.update') }}" method="POST">
            @csrf @method('PATCH')

            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama</label>
                <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required
                    class="w-full border border-stone-200/70 rounded-lg px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                @error('name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="mb-6">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Email</label>
                <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required
                    class="w-full border border-stone-200/70 rounded-lg px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                @error('email')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="border-t border-stone-100 pt-5 mb-5">
                <div class="mb-1 flex items-center gap-2">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="text-stone-400"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                    <span class="text-xs font-medium text-stone-500 uppercase tracking-wider">Ubah Password</span>
                </div>
                <p class="text-xs text-stone-400 mb-4">Kosongkan jika tidak ingin mengubah password.</p>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-stone-400 mb-1">Password saat ini</label>
                        <input type="password" name="current_password" placeholder="••••••••"
                            class="w-full border border-stone-200/70 rounded-lg px-4 py-3 text-stone-900 placeholder-stone-300 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                        @error('current_password')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-stone-400 mb-1">Password baru</label>
                        <input type="password" name="password" placeholder="Min. 6 karakter"
                            class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-300 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                        @error('password')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-stone-400 mb-1">Ulangi password baru</label>
                        <input type="password" name="password_confirmation" placeholder="••••••••"
                            class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-300 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    </div>
                </div>
            </div>

            <button type="submit"
                class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-3 min-h-[44px] transition-colors">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v14z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg>
                Simpan Perubahan
            </button>
        </form>
    </div>

    {{-- Account meta --}}
    <div class="bg-stone-50 border border-stone-200 rounded-2xl p-5">
        <div class="grid grid-cols-2 gap-3 text-sm">
            <div>
                <div class="text-xs text-stone-400 mb-0.5">Role</div>
                <div class="font-medium text-stone-700 capitalize">{{ auth()->user()->role }}</div>
            </div>
            <div>
                <div class="text-xs text-stone-400 mb-0.5">Bergabung</div>
                <div class="font-medium text-stone-700">{{ auth()->user()->created_at->format('d M Y') }}</div>
            </div>
            <div class="col-span-2">
                <div class="text-xs text-stone-400 mb-0.5">Status akun</div>
                <div class="font-medium {{ auth()->user()->is_active ? 'text-emerald-600' : 'text-red-500' }}">
                    {{ auth()->user()->is_active ? 'Aktif' : 'Nonaktif' }}
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

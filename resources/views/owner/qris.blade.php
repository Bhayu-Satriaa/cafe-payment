@php $activeMenu = 'qris'; @endphp
@extends('layouts.admin')

@section('title', 'QRIS Management')
@section('header', 'QRIS Management')
@section('subtitle', 'Upload QRIS untuk pembayaran')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white border border-stone-200 rounded-2xl p-6">
        <h3 class="text-base font-semibold text-stone-900 mb-5">QRIS Aktif</h3>
        @if($activeQris)
            <div class="bg-stone-50 border border-stone-100 rounded-xl p-5 text-center">
                <div class="w-40 h-40 sm:w-[200px] sm:h-[200px] mx-auto mb-4 rounded-xl overflow-hidden border border-stone-200 bg-white flex items-center justify-center">
                    <img src="{{ asset('storage/' . $activeQris->image_path) }}" alt="QRIS {{ $activeQris->merchant_name }}" class="max-w-full max-h-full object-contain">
                </div>
                <h4 class="text-stone-900 font-semibold mb-1">{{ $activeQris->merchant_name }}</h4>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Aktif</span>
                @if($activeQris->payload)
                <p class="text-emerald-700 text-xs mt-2">✓ QR code berhasil dibaca</p>
                @else
                <p class="text-amber-700 text-xs mt-2">⚠ QR code tidak terbaca — upload ulang</p>
                @endif
                <p class="text-stone-400 text-xs mt-3">Diperbarui: {{ \Carbon\Carbon::parse($activeQris->updated_at)->format('d/m/Y H:i') }}</p>
            </div>
        @else
            <div class="bg-stone-50 border border-stone-100 rounded-xl p-10 text-center">
                <div class="text-stone-300 mb-3">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                </div>
                <p class="text-stone-500">Belum ada QRIS</p>
                <p class="text-stone-400 text-sm mt-1">Upload QRIS melalui form di samping</p>
            </div>
        @endif
    </div>

    <div class="bg-white border border-stone-200 rounded-2xl p-6">
        <h3 class="text-base font-semibold text-stone-900 mb-5">{{ $activeQris ? 'Ganti QRIS' : 'Upload QRIS' }}</h3>

        <form method="POST" action="{{ route('owner.qris.upload') }}" enctype="multipart/form-data">
            @csrf
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama Merchant</label>
                <input type="text" name="merchant_name" value="{{ old('merchant_name') }}" placeholder="Nama merchant atau kafe" required class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>

            <div class="mb-5">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Gambar QRIS</label>
                <input type="file" name="qris_image" accept="image/jpeg,image/png" required class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-700 file:mr-4 file:py-1.5 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-medium file:bg-stone-100 file:text-stone-700 hover:file:bg-stone-200 min-h-[44px]">
                <p class="text-stone-400 text-xs mt-2">Format: JPEG, PNG. Maks: 2MB. QR code otomatis dibaca.</p>
            </div>

            <button type="submit" class="w-full inline-flex items-center justify-center rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-3 min-h-[44px] transition-colors">
                {{ $activeQris ? 'Ganti QRIS' : 'Upload QRIS' }}
            </button>
        </form>
    </div>
</div>
@endsection

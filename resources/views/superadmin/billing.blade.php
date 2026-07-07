@php $activeMenu = 'billing'; @endphp
@extends('layouts.admin')

@section('title', 'Billing Platform')
@section('header', 'Billing Platform')
@section('subtitle', 'Kelola QRIS billing dan verifikasi pembayaran owner')

@section('content')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
    <div class="bg-white border border-red-200 rounded-lg p-5">
        <div class="text-xs font-medium text-red-500 uppercase tracking-wider mb-1">Belum Bayar</div>
        <div class="text-2xl font-semibold text-red-600 tabular-nums">Rp {{ number_format($stats['total_unpaid'], 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-amber-200 rounded-lg p-5">
        <div class="text-xs font-medium text-amber-600 uppercase tracking-wider mb-1">Menunggu Verifikasi</div>
        <div class="text-2xl font-semibold text-amber-700 tabular-nums">Rp {{ number_format($stats['total_paid'], 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-emerald-200 rounded-lg p-5">
        <div class="text-xs font-medium text-emerald-600 uppercase tracking-wider mb-1">Terverifikasi</div>
        <div class="text-2xl font-semibold text-emerald-700 tabular-nums">Rp {{ number_format($stats['total_verified'], 0, ',', '.') }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- QRIS Settings --}}
    <div class="bg-white border border-stone-200/70 rounded-lg p-6">
        <h3 class="font-semibold text-stone-900 mb-4">QRIS Billing</h3>

        @if($setting && $setting->qris_image_path)
        <div class="mb-4 text-center">
            <img src="{{ Storage::url($setting->qris_image_path) }}" alt="QRIS" class="w-48 h-48 object-contain mx-auto rounded-xl border border-stone-200/70">
            @if($setting->merchant_name)
            <p class="text-xs text-stone-500 mt-2">{{ $setting->merchant_name }}</p>
            @endif
        </div>
        @else
        <div class="mb-4 flex flex-col items-center justify-center h-40 bg-stone-50 rounded-xl border border-dashed border-stone-300">
            <span class="text-3xl mb-2 opacity-30">💳</span>
            <p class="text-xs text-stone-400">Belum ada QRIS</p>
        </div>
        @endif

        <form method="POST" action="{{ route('superadmin.billing.settings.update') }}" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Upload QRIS Baru</label>
                <input type="file" name="qris_image" accept="image/jpeg,image/png,image/jpg"
                    class="w-full border border-stone-200/70 rounded-xl px-3 py-2 text-stone-700 file:mr-2 file:py-1 file:px-2 file:rounded-full file:border-0 file:bg-stone-100 file:text-stone-700 file:text-xs hover:file:bg-stone-200 text-xs">
            </div>
            <div class="mb-3">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Nama Merchant</label>
                <input type="text" name="merchant_name" value="{{ old('merchant_name', $setting?->merchant_name) }}"
                    placeholder="Nama merchant QRIS..."
                    class="w-full border border-stone-200/70 rounded-xl px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 outline-none transition min-h-[40px]">
            </div>
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Instruksi Pembayaran</label>
                <textarea name="instructions" rows="3" placeholder="Contoh: Transfer ke BCA 123456789 a/n Platform..."
                    class="w-full border border-stone-200/70 rounded-xl px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 outline-none transition resize-none">{{ old('instructions', $setting?->instructions) }}</textarea>
            </div>
            <button type="submit" class="w-full rounded-lg bg-stone-900 hover:bg-stone-700 text-white text-sm font-medium py-2.5 min-h-[44px] transition">
                Simpan QRIS
            </button>
        </form>
    </div>

    {{-- Invoice list --}}
    <div class="lg:col-span-2">
        <div class="bg-white border border-stone-200/70 rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-stone-100">
                <h3 class="font-semibold text-stone-900">Semua Tagihan Owner</h3>
            </div>

            <div class="divide-y divide-stone-100">
                {{-- Bulan berjalan (preview, belum final) --}}
                @foreach($running as $run)
                <div class="px-6 py-4 flex items-center justify-between gap-4 bg-stone-50/60">
                    <div class="flex-1 min-w-0">
                        <div class="font-semibold text-stone-900 text-sm">{{ $run->owner->name ?? '-' }}</div>
                        <div class="text-xs text-stone-400">{{ $run->periodLabel() }} : bulan berjalan (belum final)</div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="font-semibold text-stone-900 tabular-nums text-sm mb-1">Rp {{ number_format($run->amount, 0, ',', '.') }}</div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-stone-500">⏳ Berjalan</span>
                    </div>
                    <div class="shrink-0 min-w-[80px] text-right">
                        <span class="text-xs text-stone-300">-</span>
                    </div>
                </div>
                @endforeach

                @if($invoices->isEmpty())
                <div class="px-6 py-10 text-center text-stone-400">
                    <p class="text-sm">Belum ada tagihan final. Tagihan resmi muncul tiap awal bulan untuk bulan sebelumnya.</p>
                </div>
                @endif

                @foreach($invoices as $invoice)
                <div class="px-6 py-4 flex items-center justify-between gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="font-semibold text-stone-900 text-sm">{{ $invoice->owner->name ?? '-' }}</div>
                        <div class="text-xs text-stone-400">{{ $invoice->periodLabel() }}</div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="font-semibold text-stone-900 tabular-nums text-sm mb-1">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</div>
                        @if($invoice->status === 'unpaid')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700">Belum Bayar</span>
                        @elseif($invoice->status === 'paid')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700">Menunggu Verifikasi</span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">✓ Verified</span>
                        @endif
                    </div>
                    <div class="shrink-0 min-w-[80px] text-right">
                        @if($invoice->status === 'paid')
                        <form method="POST" action="{{ route('superadmin.billing.verify', $invoice) }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium px-3 py-1.5 min-h-[32px] transition">
                                Verifikasi
                            </button>
                        </form>
                        @elseif($invoice->status === 'verified')
                        <span class="text-xs text-stone-400">{{ $invoice->verified_at?->format('d M Y') }}</span>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            @if($invoices->hasPages())
            <div class="px-6 py-4 border-t border-stone-100">
                {{ $invoices->links() }}
            </div>
            @endif
        </div>
    </div>

</div>
@endsection

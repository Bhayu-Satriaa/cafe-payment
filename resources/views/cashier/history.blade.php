@php $activeMenu = 'history'; @endphp
@extends('layouts.admin')

@section('title', 'Riwayat Pesanan')
@section('header', 'Riwayat Pesanan')
@section('subtitle', 'Semua pesanan selesai dan dibatalkan')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 mb-6">
    <div class="bg-white border border-stone-200/70 rounded-lg p-4 text-center">
        <div class="text-2xl lg:text-3xl font-light text-stone-900 tabular-nums">{{ $stats['total_orders'] }}</div>
        <div class="text-xs text-stone-500 mt-1 font-medium">Total Pesanan</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4 text-center">
        <div class="text-2xl lg:text-3xl font-light text-emerald-700 tabular-nums">{{ $stats['completed'] }}</div>
        <div class="text-xs text-stone-500 mt-1 font-medium">Selesai</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4 text-center">
        <div class="text-2xl lg:text-3xl font-light text-red-600 tabular-nums">{{ $stats['cancelled'] }}</div>
        <div class="text-xs text-stone-500 mt-1 font-medium">Dibatalkan</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4 text-center">
        <div class="text-base lg:text-lg font-semibold text-stone-900 tabular-nums">Rp {{ number_format($stats['gross_income'], 0, ',', '.') }}</div>
        <div class="text-xs text-stone-500 mt-1 font-medium">Total Dibayar</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4 text-center">
        <div class="text-base lg:text-lg font-semibold text-amber-700 tabular-nums">Rp {{ number_format($stats['platform_fee'], 0, ',', '.') }}</div>
        <div class="text-xs text-stone-500 mt-1 font-medium">Platform Fee</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4 text-center">
        <div class="text-base lg:text-lg font-semibold text-emerald-700 tabular-nums">Rp {{ number_format($stats['net_income'], 0, ',', '.') }}</div>
        <div class="text-xs text-stone-500 mt-1 font-medium">Pendapatan Bersih</div>
    </div>
</div>

<div class="bg-white border border-stone-200/70 rounded-lg p-5 mb-6">
    <form method="GET" action="{{ route('cashier.history') }}" class="flex flex-wrap items-end gap-3">
        <input type="hidden" name="_filter" value="1">
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Dari</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="border border-stone-200/70 rounded-lg px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Sampai</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="border border-stone-200/70 rounded-lg px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
        </div>
        <label class="inline-flex items-center gap-2 cursor-pointer min-h-[44px] px-1 select-none">
            <input type="checkbox" name="hide_cancelled" value="1" {{ $hideCancelled ? 'checked' : '' }}
                class="w-4 h-4 rounded border-stone-300 accent-stone-900 cursor-pointer">
            <span class="text-sm text-stone-700">Sembunyikan batal</span>
        </label>
        <button type="submit" class="inline-flex items-center justify-center rounded-lg theme-btn text-white text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Filter</button>
        @if(request()->hasAny(['date_from', 'date_to', 'hide_cancelled']))
        <a href="{{ route('cashier.history') }}" class="inline-flex items-center justify-center rounded-lg border border-stone-200/70 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Reset</a>
        @endif
    </form>
</div>

<div class="space-y-3">
    @forelse($orders as $order)
    <div class="bg-white border border-stone-200/70 rounded-lg p-5">
        <div class="flex flex-wrap justify-between items-start gap-2 mb-3">
            <div>
                <span class="font-semibold text-stone-900">{{ $order->order_number }}</span>
                <span class="text-stone-500 text-sm"> - {{ $order->is_takeaway ? 'Take Away' : 'Meja '.$order->table_code }}</span>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @if($order->status === 'completed')
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700">Selesai</span>
                @elseif($order->status === 'cancelled')
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-red-50 text-red-700">Dibatalkan</span>
                @elseif($order->status === 'preparing')
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-stone-100 text-stone-700">Disiapkan</span>
                @elseif($order->status === 'ready')
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-700">Siap</span>
                @else
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-stone-100 text-stone-600">{{ $order->status }}</span>
                @endif
                @if($order->payment_status === 'paid')
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700">Lunas</span>
                @else
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700">Belum Bayar</span>
                @endif
            </div>
        </div>

        <div class="mb-3 p-3 rounded-xl bg-stone-50 space-y-2">
            @foreach($order->items as $item)
            @php
                $sizeDiff = 0;
                if ($item->size && $item->menu && $item->menu->sizes) {
                    foreach ($item->menu->sizes as $s) {
                        if (($s['name'] ?? null) === $item->size) { $sizeDiff = (int) ($s['price_diff'] ?? 0); break; }
                    }
                }
                $base = (int) $item->price - $sizeDiff;
            @endphp
            <div class="py-1.5 {{ !$loop->last ? 'border-b border-stone-200' : '' }}">
                <div class="flex justify-between items-center gap-2">
                    <span class="font-medium text-stone-900">{{ $item->quantity }}× {{ $item->item_name ?? $item->menu?->name ?? '—' }}</span>
                    <span class="font-semibold text-stone-900 tabular-nums shrink-0">Rp {{ number_format($base, 0, ',', '.') }}</span>
                </div>
                @if($item->temperature || $item->sugar_level)
                <div class="flex flex-wrap gap-1 mt-1.5">
                    @if($item->temperature)<span class="text-xs px-2 py-0.5 rounded-full font-medium {{ $item->temperature === 'hot' ? 'bg-red-50 text-red-700' : 'bg-blue-50 text-blue-700' }}">{{ $item->temperature === 'hot' ? '🔥 Hot' : '❄️ Cold' }}</span>@endif
                    @if($item->sugar_level)<span class="text-xs px-2 py-0.5 rounded-full font-medium {{ $item->sugar_level === 'normal' ? 'bg-stone-100 text-stone-600' : 'bg-amber-50 text-amber-700' }}">🍬 {{ $item->sugar_level === 'normal' ? 'Normal Sugar' : ($item->sugar_level === 'less' ? 'Less Sugar' : 'No Sugar') }}</span>@endif
                </div>
                @endif
                @include('partials.item-breakdown', ['item' => $item])
                @if($item->item_notes)
                <div class="text-xs text-amber-700 mt-1 italic">📝 {{ $item->item_notes }}</div>
                @endif
            </div>
            @endforeach
        </div>

        <div class="bg-stone-50 rounded-xl p-3 space-y-1.5 text-sm">
            <div class="flex justify-between">
                <span class="text-stone-500">Metode</span>
                <span class="font-medium text-stone-900">{{ $order->payment_method === 'qris' ? 'QRIS' : 'Tunai' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-stone-500">Total</span>
                <span class="font-semibold text-stone-900 tabular-nums">Rp {{ number_format($order->total + $order->unique_code, 0, ',', '.') }}</span>
            </div>
            @if($order->unique_code > 0)
            <div class="border-t border-stone-200 mt-2 pt-2 space-y-1">
                <div class="flex justify-between">
                    <span class="text-amber-700">Platform Fee</span>
                    <span class="font-semibold text-amber-700 tabular-nums">Rp {{ number_format($order->unique_code, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-emerald-700 font-semibold">Pendapatan Bersih</span>
                    <span class="text-emerald-700 font-semibold tabular-nums">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                </div>
            </div>
            @endif
        </div>

        <div class="flex items-center justify-between mt-3">
            <p class="text-xs text-stone-500">{{ $order->created_at->format('d M Y, H:i') }}</p>
            <button onclick="printReceiptInline('{{ route('cashier.order.receipt', ['order' => $order, 'bare' => 1]) }}')" class="inline-flex items-center gap-1 text-xs theme-link font-medium">
                🧾 Cetak Resi
            </button>
        </div>
        <p class="text-xs text-stone-400 italic mt-1">Data ini tidak dapat dihapus atau diubah</p>
    </div>
    @empty
    <div class="bg-white border border-stone-200 rounded-2xl p-12 text-center text-stone-500">
        <div class="text-4xl mb-3 opacity-30">📩</div>
        <p class="font-medium text-stone-900">Belum ada riwayat pesanan</p>
    </div>
    @endforelse
</div>

@if($orders->hasPages())
<div class="flex justify-center gap-1.5 py-6">
    {{ $orders->links() }}
</div>
@endif

<div id="print-container" class="hidden"></div>

@push('styles')
<style>
@media print {
    @page { margin: 5mm; }
    html, body { overflow: visible !important; height: auto !important; background: #fff !important; }
    body.printing > *:not(#print-container) { display: none !important; }
    body.printing #print-container {
        display: block !important;
        width: 100%;
        filter: none !important;
        -webkit-filter: none !important;
        page-break-inside: avoid;
        break-inside: avoid;
    }
    #print-container #receipt {
        filter: none !important;
        -webkit-filter: none !important;
        box-shadow: none !important;
        border: none !important;
    }
}
</style>
@endpush

@push('scripts')
<script>
function printReceiptInline(url) {
    // Cetak via iframe tersembunyi yang memuat halaman struk standalone (url
    // sudah berisi ?bare=1). Tetap di halaman ini, tanpa tab baru.
    var old = document.getElementById('rcptFrame');
    if (old) old.remove();
    var f = document.createElement('iframe');
    f.id = 'rcptFrame';
    f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
    f.onload = function () {
        setTimeout(function () {
            try { f.contentWindow.focus(); f.contentWindow.print(); } catch (e) {}
        }, 300);
    };
    f.src = url;
    document.body.appendChild(f);
}
</script>
@endpush
@endsection

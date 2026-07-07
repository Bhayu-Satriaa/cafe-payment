@php $activeMenu = 'dashboard'; @endphp
@extends('layouts.admin')

@section('title', 'Dashboard Owner')
@section('header', 'Dashboard Owner')
@section('subtitle', 'Ringkasan penjualan dan aktivitas hari ini')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white border border-stone-200 rounded-2xl p-5">
        <p class="text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Hari Ini</p>
        <h2 class="text-2xl font-light text-stone-900 tabular-nums">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</h2>
        <p class="text-xs text-stone-500 mt-1">Pendapatan bersih</p>
        <p class="text-xs text-amber-700 mt-1">Fee: Rp {{ number_format($todayFee ?? 0, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white border border-stone-200 rounded-2xl p-5">
        <p class="text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Minggu Ini</p>
        <h2 class="text-2xl font-light text-stone-900 tabular-nums">Rp {{ number_format($weekRevenue, 0, ',', '.') }}</h2>
        <p class="text-xs text-stone-500 mt-1">Pendapatan bersih</p>
        <p class="text-xs text-amber-700 mt-1">Fee: Rp {{ number_format($weekFee ?? 0, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white border border-stone-200 rounded-2xl p-5">
        <p class="text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Bulan Ini</p>
        <h2 class="text-2xl font-light text-stone-900 tabular-nums">Rp {{ number_format($monthRevenue, 0, ',', '.') }}</h2>
        <p class="text-xs text-stone-500 mt-1">Pendapatan bersih</p>
        <p class="text-xs text-amber-700 mt-1">Fee: Rp {{ number_format($monthFee ?? 0, 0, ',', '.') }}</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
    <div class="bg-white border border-stone-200 rounded-2xl p-6">
        <h3 class="text-base font-semibold text-stone-900 mb-5">Pendapatan 7 Hari Terakhir</h3>
        <div class="flex items-end gap-2 h-[200px] pt-5">
            @php $maxRev = $dailyRevenue->max('revenue') ?: 1; @endphp
            @foreach($dailyRevenue as $day)
                @php
                    $height = ($day->revenue / $maxRev) * 100;
                @endphp
                <div class="flex-1 flex flex-col items-center h-full justify-end">
                    <div class="w-full max-w-[48px] {{ $loop->last ? 'bg-stone-900' : 'bg-stone-300' }} rounded-t-lg min-h-[4px] transition-all duration-300 relative" style="height: {{ $height }}%;">
                        <span class="absolute -top-5 left-1/2 -translate-x-1/2 text-stone-500 text-[10px] whitespace-nowrap">Rp{{ number_format($day->revenue, 0, ',', '.') }}</span>
                    </div>
                    <span class="text-stone-500 text-xs mt-2 font-medium">
                        {{ \Carbon\Carbon::parse($day->date)->isoFormat('dd') }}
                    </span>
                    <span class="text-stone-400 text-[10px]">{{ \Carbon\Carbon::parse($day->date)->format('d/m') }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white border border-stone-200 rounded-2xl p-6">
        <h3 class="text-base font-semibold text-stone-900 mb-5">Metode Pembayaran</h3>
        @php $totalPayments = $paymentStats->sum('count') ?: 1; @endphp
        <div class="space-y-4">
        @foreach($paymentStats as $stat)
            @php
                $pct = round(($stat->count / $totalPayments) * 100);
                $isQris = strtolower($stat->payment_method) === 'qris';
            @endphp
            <div>
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center font-semibold text-xs {{ $isQris ? 'bg-stone-900 text-white' : 'bg-stone-100 text-stone-700' }}">
                            {{ $isQris ? 'QR' : 'CH' }}
                        </div>
                        <div>
                            <p class="text-stone-900 font-medium capitalize">{{ $stat->payment_method }}</p>
                            <p class="text-stone-500 text-xs">{{ $stat->count }} transaksi</p>
                        </div>
                    </div>
                    <span class="text-stone-900 font-semibold tabular-nums">{{ $pct }}%</span>
                </div>
                <div class="w-full h-1.5 bg-stone-100 rounded-full overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-500 {{ $isQris ? 'bg-stone-900' : 'bg-stone-400' }}" style="width: {{ $pct }}%;"></div>
                </div>
                <p class="text-stone-500 text-xs mt-2 tabular-nums">Total: Rp {{ number_format($stat->total, 0, ',', '.') }}</p>
            </div>
        @endforeach
        </div>
    </div>
</div>

<div class="bg-white border border-stone-200 rounded-2xl p-6">
    <div class="flex items-center justify-between mb-5">
        <h3 class="text-base font-semibold text-stone-900">Pesanan Hari Ini</h3>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-stone-700">{{ $todayOrders->count() }} pesanan</span>
    </div>

    <div class="overflow-x-auto -mx-2">
        <table class="w-full">
            <thead>
                <tr class="border-b border-stone-200">
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">No. Pesanan</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Total</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Fee</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Pembayaran</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Waktu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($todayOrders as $order)
                    <tr class="border-b border-stone-100">
                        <td class="px-2 py-3 font-medium text-stone-900">{{ $order->order_number }}</td>
                        <td class="px-2 py-3 text-stone-700 tabular-nums">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                        <td class="px-2 py-3 tabular-nums">
                            @if(($order->unique_code ?? 0) > 0)
                                <span class="text-amber-700">Rp {{ number_format($order->unique_code, 0, ',', '.') }}</span>
                            @else
                                <span class="text-stone-300">—</span>
                            @endif
                        </td>
                        <td class="px-2 py-3">
                            @php $isQrisOrder = strtolower($order->payment_method) === 'qris'; @endphp
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $isQrisOrder ? 'bg-stone-900 text-white' : 'bg-stone-100 text-stone-700' }}">
                                {{ $order->payment_method }}
                            </span>
                        </td>
                        <td class="px-2 py-3 text-stone-600 text-sm tabular-nums">{{ \Carbon\Carbon::parse($order->created_at)->format('H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-10 px-2 text-center text-stone-500">Belum ada pesanan hari ini</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

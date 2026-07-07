@php $activeMenu = 'dashboard'; @endphp

@extends('layouts.admin')

@section('header', 'Dashboard Super Admin')

@php
$stats = $stats ?? ['total_owners' => 0, 'total_cashiers' => 0, 'total_orders' => 0, 'total_revenue' => 0, 'today_orders' => 0, 'today_revenue' => 0, 'month_revenue' => 0, 'month_fee' => 0, 'month_orders' => 0];
$recentOrders = $recentOrders ?? collect();
$tz   = $siteOwner->timezone ?? 'Asia/Jakarta';
$hour = now($tz)->hour;
if ($hour < 10) $greeting = 'Selamat Pagi';
elseif ($hour < 15) $greeting = 'Selamat Siang';
elseif ($hour < 18) $greeting = 'Selamat Sore';
else $greeting = 'Selamat Malam';
@endphp

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-semibold text-stone-900 tracking-tight">{{ $greeting }}, {{ Auth::user()->name ?? 'Super Admin' }}</h1>
    <p class="text-sm text-stone-500 mt-1">Selamat datang di panel Super Admin · {{ now()->translatedFormat('l, d F Y') }}</p>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-7">
    <div class="bg-white border border-stone-200/70 rounded-lg p-5">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider">Total Pemilik</div>
        <div class="text-3xl font-semibold text-stone-900 mt-2 tabular-nums">{{ $stats['total_owners'] ?? 0 }}</div>
        <div class="text-stone-500 text-xs mt-1">Restoran terdaftar</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-5">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider">Total Kasir</div>
        <div class="text-3xl font-semibold text-stone-900 mt-2 tabular-nums">{{ $stats['total_cashiers'] ?? 0 }}</div>
        <div class="text-stone-500 text-xs mt-1">Pengguna aktif</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-5">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider">Total Pesanan</div>
        <div class="text-3xl font-semibold text-stone-900 mt-2 tabular-nums">{{ $stats['total_orders'] ?? 0 }}</div>
        <div class="text-stone-500 text-xs mt-1">Semua waktu</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-5">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider">Total Pendapatan</div>
        <div class="text-xl font-semibold text-stone-900 mt-2 tabular-nums">Rp {{ number_format($stats['total_revenue'] ?? 0, 0, ',', '.') }}</div>
        <div class="text-amber-700 text-xs mt-1 tabular-nums">Fee: Rp {{ number_format($stats['total_fee'] ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-5">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider">Pesanan Hari Ini</div>
        <div class="text-3xl font-semibold text-stone-900 mt-2 tabular-nums">{{ $stats['today_orders'] ?? 0 }}</div>
        <div class="text-stone-500 text-xs mt-1">{{ now()->format('d M Y') }}</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-5">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider">Pendapatan Hari Ini</div>
        <div class="text-xl font-semibold text-stone-900 mt-2 tabular-nums">Rp {{ number_format($stats['today_revenue'] ?? 0, 0, ',', '.') }}</div>
        <div class="text-amber-700 text-xs mt-1 tabular-nums">Fee: Rp {{ number_format($stats['today_fee'] ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-5 col-span-2 lg:col-span-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-xs font-medium text-stone-500 uppercase tracking-wider">Pendapatan Bulan Ini</div>
                <div class="text-2xl font-semibold text-stone-900 mt-2 tabular-nums">Rp {{ number_format($stats['month_revenue'] ?? 0, 0, ',', '.') }}</div>
                <div class="text-amber-700 text-xs mt-1 tabular-nums">Fee: Rp {{ number_format($stats['month_fee'] ?? 0, 0, ',', '.') }} &nbsp;·&nbsp; Gross: Rp {{ number_format(($stats['month_revenue'] ?? 0) + ($stats['month_fee'] ?? 0), 0, ',', '.') }}</div>
            </div>
            <div class="text-right">
                <div class="text-xs text-stone-400">{{ now()->translatedFormat('F Y') }}</div>
                <div class="text-2xl font-semibold text-stone-400 mt-1 tabular-nums">{{ $stats['month_orders'] ?? 0 }} <span class="text-sm">pesanan</span></div>
            </div>
        </div>
    </div>
</div>

<div class="bg-white border border-stone-200/70 rounded-lg p-6">
    <div class="flex items-center justify-between mb-4 pb-4 border-b border-stone-200/70">
        <h2 class="text-base font-semibold text-stone-900">Pesanan Terbaru</h2>
        <a href="{{ route('superadmin.transactions') }}" class="theme-link font-medium text-sm no-underline">Lihat Semua →</a>
    </div>
    <div class="overflow-x-auto -mx-2">
        <table class="w-full">
            <thead>
                <tr class="border-b border-stone-200/70">
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">No. Pesanan</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Status</th>
                    <th class="text-right text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Total</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Meja</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentOrders as $order)
                @php
                $status = $order->status ?? 'pending';
                $statusClass = match($status) {
                    'completed', 'success' => 'bg-emerald-50 text-emerald-700',
                    'preparing' => 'bg-stone-100 text-stone-700',
                    'ready' => 'bg-amber-50 text-amber-700',
                    'cancelled' => 'bg-red-50 text-red-700',
                    default => 'bg-stone-100 text-stone-700',
                };
                $statusLabel = match($status) {
                    'completed', 'success' => 'Selesai',
                    'preparing' => 'Disiapkan',
                    'ready' => 'Siap',
                    'cancelled' => 'Dibatalkan',
                    default => 'Pending',
                };
                $net = $order->total ?? 0;
                $fee = $order->unique_code ?? 0;
                @endphp
                <tr class="border-b border-stone-100">
                    <td class="px-2 py-3 font-semibold theme-link">#{{ $order->order_number ?? $order->id }}</td>
                    <td class="px-2 py-3">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $statusClass }}">{{ $statusLabel }}</span>
                    </td>
                    <td class="px-2 py-3 text-right whitespace-nowrap">
                        <span class="text-stone-900 font-semibold tabular-nums">Rp {{ number_format($net + $fee, 0, ',', '.') }}</span>
                        @if($fee > 0)
                        <div class="text-[10px] text-stone-400 tabular-nums">Net {{ number_format($net, 0, ',', '.') }} + Fee {{ number_format($fee, 0, ',', '.') }}</div>
                        @endif
                    </td>
                    <td class="px-2 py-3 text-stone-600 text-sm">{{ $order->table?->code ?? $order->table ?? '-' }}</td>
                    <td class="px-2 py-3 text-stone-500 text-xs whitespace-nowrap tabular-nums">{{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d/m H:i') : '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="py-10 px-2 text-center text-stone-500">Belum ada pesanan</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

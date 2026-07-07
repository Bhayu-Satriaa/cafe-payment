@php $activeMenu = 'trend-menu'; @endphp
@extends('layouts.admin')

@section('title', 'Trend Menu')
@section('header', 'Trend Menu')
@section('subtitle', 'Analisis performa menu dan tren penjualan')

@section('content')
<div class="inline-flex items-center bg-white border border-stone-200 rounded-full p-1 mb-6">
    @foreach([7, 30, 90] as $d)
        <a href="{{ url()->current() }}?days={{ $d }}" class="px-5 py-2 rounded-full text-sm font-medium transition-colors no-underline {{ $days == $d ? 'bg-stone-900 text-white' : 'text-stone-500 hover:text-stone-900' }}">{{ $d }} Hari</a>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
    <div class="bg-white border border-stone-200 rounded-2xl p-6">
        <h3 class="text-base font-semibold text-stone-900 mb-4">Top 10 Menu</h3>
        <div class="overflow-x-auto -mx-2">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-stone-200">
                        <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">#</th>
                        <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Nama</th>
                        <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Kategori</th>
                        <th class="text-right text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Terjual</th>
                        <th class="text-right text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topMenus as $menu)
                        <tr class="border-b border-stone-100">
                            <td class="px-2 py-3 text-stone-700 text-sm font-semibold">{{ $loop->iteration }}</td>
                            <td class="px-2 py-3 font-medium text-stone-900">{{ $menu->menu->name ?? '-' }}</td>
                            <td class="px-2 py-3 text-stone-600 text-sm">{{ $menu->menu->category ?? '-' }}</td>
                            <td class="px-2 py-3 text-stone-700 text-right font-semibold tabular-nums">{{ $menu->total_qty ?? 0 }}</td>
                            <td class="px-2 py-3 text-emerald-700 text-right tabular-nums">Rp {{ number_format($menu->total_revenue ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 px-2 text-center text-stone-500">Belum ada data</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white border border-stone-200 rounded-2xl p-6">
        <h3 class="text-base font-semibold text-stone-900 mb-4">Top 10 Add-on</h3>
        <div class="overflow-x-auto -mx-2">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-stone-200">
                        <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">#</th>
                        <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Nama</th>
                        <th class="text-right text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Terjual</th>
                        <th class="text-right text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topAddons as $addon)
                        <tr class="border-b border-stone-100">
                            <td class="px-2 py-3 text-stone-700 text-sm font-semibold">{{ $loop->iteration }}</td>
                            <td class="px-2 py-3 font-medium text-stone-900">{{ $addon->addOn->name ?? '-' }}</td>
                            <td class="px-2 py-3 text-stone-700 text-right font-semibold tabular-nums">{{ $addon->total_count ?? 0 }}</td>
                            <td class="px-2 py-3 text-emerald-700 text-right tabular-nums">Rp {{ number_format($addon->total_revenue ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-10 px-2 text-center text-stone-500">Belum ada data</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white border border-stone-200 rounded-2xl p-6">
        <h3 class="text-base font-semibold text-stone-900 mb-5">Jam Sibuk</h3>
        @php $maxPeak = $peakHours->max('count') ?: 1; @endphp
        <div class="space-y-2">
            @foreach($peakHours as $hour)
                @php $pct = ($hour->count / $maxPeak) * 100; @endphp
                <div class="flex items-center gap-3">
                    <span class="text-stone-500 text-xs w-[40px] text-right font-medium tabular-nums shrink-0">
                        {{ sprintf('%02d:00', $hour->hour ?? $hour->hourly ?? 0) }}
                    </span>
                    <div class="flex-1 h-6 bg-stone-100 rounded overflow-hidden relative">
                        <div class="h-full rounded theme-btn transition-all duration-500 min-w-[4px]" style="width: {{ $pct }}%;"></div>
                    </div>
                    <span class="text-stone-700 text-xs font-semibold tabular-nums shrink-0 min-w-[72px]">{{ $hour->count }} pesanan</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white border border-stone-200 rounded-2xl p-6">
        <h3 class="text-base font-semibold text-stone-900 mb-5">Breakdown Kategori</h3>
        <div class="grid grid-cols-2 gap-4">
            @foreach($categoryStats as $cat)
                @php
                    $isDrink = strtolower($cat->category) === 'minuman' || strtolower($cat->category) === 'drink' || strtolower($cat->category) === 'drinks';
                    $icon = $isDrink ? '☕' : '🍔';
                @endphp
                <div class="bg-stone-50 border border-stone-100 rounded-xl p-5 text-center">
                    <div class="text-4xl mb-2">{{ $icon }}</div>
                    <h4 class="text-stone-900 font-semibold mb-1 capitalize">{{ $cat->category }}</h4>
                    <p class="text-stone-500 text-xs mb-3">Total penjualan</p>
                    <div class="space-y-1">
                        <p class="text-stone-900 text-xl font-light tabular-nums">{{ $cat->total_qty ?? 0 }}</p>
                        <p class="text-stone-500 text-[10px] uppercase tracking-wider">Terjual</p>
                        <p class="text-stone-900 text-sm font-semibold tabular-nums mt-2">Rp {{ number_format($cat->total_revenue ?? 0, 0, ',', '.') }}</p>
                        <p class="text-stone-500 text-[10px] uppercase tracking-wider">Revenue</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

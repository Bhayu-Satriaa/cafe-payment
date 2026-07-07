@php $activeMenu = 'hpp'; @endphp
@extends('layouts.admin')

@section('title', 'Analisa HPP')
@section('header', 'Analisa HPP')
@section('subtitle', 'Harga Pokok Penjualan dan laba kotor per menu')

@section('content')
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
    <div class="bg-white border border-stone-200 rounded-2xl p-5">
        <p class="text-xs text-stone-500 uppercase tracking-wider mb-2">Total Revenue</p>
        <div class="text-lg font-semibold text-stone-900 tabular-nums">Rp {{ number_format($totalRevenue ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-stone-200 rounded-2xl p-5">
        <p class="text-xs text-stone-500 uppercase tracking-wider mb-2">Total HPP</p>
        <div class="text-lg font-semibold text-rose-700 tabular-nums">Rp {{ number_format($totalHpp ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-stone-200 rounded-2xl p-5">
        <p class="text-xs text-stone-500 uppercase tracking-wider mb-2">Gross Profit</p>
        <div class="text-lg font-semibold {{ $grossProfit >= 0 ? 'text-emerald-700' : 'text-red-700' }} tabular-nums">Rp {{ number_format($grossProfit ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-stone-200 rounded-2xl p-5">
        <p class="text-xs text-stone-500 uppercase tracking-wider mb-2">HPP %</p>
        <div class="text-lg font-semibold {{ $hppPercentage > 60 ? 'text-red-700' : ($hppPercentage > 40 ? 'text-amber-700' : 'text-emerald-700') }} tabular-nums">{{ $hppPercentage ?? 0 }}%</div>
    </div>
</div>

<div class="bg-white border border-stone-200 rounded-2xl p-5 mb-5">
    <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Dari Tanggal</label>
            <input type="date" name="date_from" value="{{ $dateFrom ?? request('date_from') }}" class="border border-stone-200 rounded-xl px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Sampai</label>
            <input type="date" name="date_to" value="{{ $dateTo ?? request('date_to') }}" class="border border-stone-200 rounded-xl px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
        </div>
        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Filter</button>
        @if(request('date_from') || request('date_to'))
            <a href="{{ url()->current() }}" class="inline-flex items-center justify-center rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Reset</a>
        @endif
    </form>
</div>

<div class="bg-white border border-stone-200 rounded-2xl p-6">
    <h3 class="text-base font-semibold text-stone-900 mb-4">Breakdown HPP per Menu</h3>
    <div class="overflow-x-auto -mx-2">
        <table class="w-full">
            <thead>
                <tr class="border-b border-stone-200">
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Menu</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Qty Terjual</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Revenue</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Modal/Unit</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Total HPP</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Laba Kotor</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Margin</th>
                </tr>
            </thead>
            <tbody>
                @forelse($menuStats as $stat)
                    <tr class="border-b border-stone-100">
                        <td class="px-2 py-3 font-medium text-stone-900">{{ $stat['name'] }}</td>
                        <td class="px-2 py-3 text-stone-700 tabular-nums">{{ $stat['qty'] }}</td>
                        <td class="px-2 py-3 text-stone-700 tabular-nums">Rp {{ number_format($stat['revenue'], 0, ',', '.') }}</td>
                        <td class="px-2 py-3 text-stone-700 tabular-nums">Rp {{ number_format($stat['unit_cost'], 0, ',', '.') }}</td>
                        <td class="px-2 py-3 text-rose-700 tabular-nums">Rp {{ number_format($stat['total_cost'], 0, ',', '.') }}</td>
                        <td class="px-2 py-3 {{ $stat['profit'] >= 0 ? 'text-emerald-700' : 'text-red-700' }} tabular-nums font-semibold">Rp {{ number_format($stat['profit'], 0, ',', '.') }}</td>
                        <td class="px-2 py-3">
                            @php
                                $margin = $stat['margin'];
                                $marginClass = $margin >= 60 ? 'text-emerald-700 bg-emerald-50' : ($margin >= 40 ? 'text-amber-700 bg-amber-50' : 'text-red-700 bg-red-50');
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $marginClass }}">
                                {{ $margin }}%
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-10 px-2 text-center text-stone-500">Belum ada data penjualan</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

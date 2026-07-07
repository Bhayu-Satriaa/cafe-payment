@php $activeMenu = 'open-bill'; @endphp
@extends('layouts.admin')

@section('title', 'Open Bill - Kasir')
@section('header', 'Open Bill')
@section('subtitle', 'Pilih meja untuk buka bill')

@php
$tables = ($tables ?? collect())->filter(fn($t) => $t->code !== 'TAKEAWAY');
$openBills = $openBills ?? collect();
@endphp

@section('content')
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
    @forelse($tables as $table)
    @php $bill = $openBills->get($table->id); @endphp
    <div class="bg-white border rounded-2xl p-5 text-center {{ $bill ? 'border-stone-300 bg-stone-50/50' : 'border-stone-200' }}" style="{{ $bill ? 'border-color:rgba(var(--theme-r),var(--theme-g),var(--theme-b),.4);background-color:rgba(var(--theme-r),var(--theme-g),var(--theme-b),.04)' : '' }}">
        <div class="text-4xl font-light text-stone-900 tracking-tight">{{ $table->code }}</div>
        <div class="text-xs text-stone-500 mt-1 mb-3">{{ $table->name ?? 'Meja' }}</div>

        @if($bill)
        <div class="rounded-xl px-3 py-2 mb-3 text-sm" style="background-color:rgba(var(--theme-r),var(--theme-g),var(--theme-b),.1);border:1px solid rgba(var(--theme-r),var(--theme-g),var(--theme-b),.25)">
            <div class="font-semibold tabular-nums theme-link">Rp {{ number_format($bill->total + $bill->unique_code, 0, ',', '.') }}</div>
            <div class="theme-link text-xs opacity-70">{{ $bill->items->sum('quantity') }} item · {{ $bill->order_number }}</div>
        </div>
        @else
        <div class="text-xs text-stone-400 mb-3">Belum ada bill</div>
        @endif

        <a href="{{ route('cashier.order.form', ['table' => $table->code]) }}" class="block w-full rounded-full theme-btn text-white px-4 py-3 text-sm font-medium min-h-[48px] transition-colors inline-flex items-center justify-center">
            {{ $bill ? 'Tambah' : 'Buka Bill' }}
        </a>
    </div>
    @empty
    <div class="col-span-full text-center py-20 text-stone-500">
        <div class="text-5xl mb-4 opacity-30">📋</div>
        <p class="font-medium text-stone-900">Belum ada meja</p>
        <p class="text-sm mt-1">Tambah meja di menu <a href="{{ route('cashier.tables.manage') }}" class="theme-link underline">Kelola Meja</a></p>
    </div>
    @endforelse
</div>
@endsection

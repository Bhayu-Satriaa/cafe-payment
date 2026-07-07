@php $activeMenu = 'reports'; @endphp
@extends('layouts.admin')

@section('title', 'Laporan Keuangan')
@section('header', 'Laporan Keuangan')
@section('subtitle', 'Rekap transaksi dan pendapatan kafe')

@section('content')
<div class="flex items-center justify-end gap-2 mb-5">
    <a href="{{ route('owner.reports.export', request()->only(['date_from', 'date_to'])) }}" class="inline-flex items-center gap-2 rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">
        <span>Download CSV</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
    </a>
    <a href="{{ route('owner.reports.export-pdf', request()->only(['date_from', 'date_to'])) }}" target="_blank" class="inline-flex items-center gap-2 rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">
        <span>Export PDF</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
    </a>
</div>

<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 mb-6">
    <div class="bg-white border border-stone-200 rounded-2xl p-5">
        <p class="text-xs text-stone-500 uppercase tracking-wider mb-2">Total Pesanan</p>
        <div class="text-2xl font-light text-stone-900 tabular-nums">{{ $summary['total_orders'] ?? 0 }}</div>
    </div>
    <div class="bg-white border border-stone-200 rounded-2xl p-5">
        <p class="text-xs text-stone-500 uppercase tracking-wider mb-2">Pendapatan</p>
        <div class="text-lg font-semibold text-stone-900 tabular-nums">Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-stone-200 rounded-2xl p-5">
        <p class="text-xs text-stone-500 uppercase tracking-wider mb-2">Platform Fee</p>
        <div class="text-lg font-semibold text-amber-700 tabular-nums">Rp {{ number_format($summary['total_fee'] ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-stone-200 rounded-2xl p-5">
        <p class="text-xs text-stone-500 uppercase tracking-wider mb-2">Gross Revenue</p>
        <div class="text-lg font-semibold text-stone-900 tabular-nums">Rp {{ number_format($summary['gross_revenue'] ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-stone-200 rounded-2xl p-5 col-span-2 md:col-span-1">
        <p class="text-xs text-stone-500 uppercase tracking-wider mb-2">Rata-rata / Order</p>
        <div class="text-lg font-semibold text-stone-900 tabular-nums">Rp {{ number_format($summary['avg_order'] ?? 0, 0, ',', '.') }}</div>
    </div>
</div>

<div class="bg-white border border-stone-200 rounded-2xl p-5 mb-5">
    <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Dari Tanggal</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="border border-stone-200 rounded-xl px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Sampai</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="border border-stone-200 rounded-xl px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
        </div>
        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Filter</button>
        @if(request('date_from') || request('date_to'))
            <a href="{{ url()->current() }}" class="inline-flex items-center justify-center rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Reset</a>
        @endif
    </form>
</div>

<div class="bg-white border border-stone-200 rounded-2xl p-6">
    <h3 class="text-base font-semibold text-stone-900 mb-4">Daftar Pesanan</h3>
    <div class="overflow-x-auto -mx-2">
        <table class="w-full">
            <thead>
                <tr class="border-b border-stone-200">
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">No. Pesanan</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Items</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Total</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Fee</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Gross</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Metode</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Tanggal</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr class="border-b border-stone-100">
                        <td class="px-2 py-3 font-medium text-stone-900">{{ $order->order_number }}</td>
                        <td class="px-2 py-3 text-stone-700 text-sm">
                            @if(isset($order->items) && $order->items->count())
                                @foreach($order->items as $item)
                                    @php
                                        $label = $item->item_name ?? $item->menu?->name ?? '-';
                                        if ($item->size) $label .= ' ('.$item->size.')';
                                        $addonNames = $item->addons->pluck('name')->implode(', ');
                                    @endphp
                                    <div class="mb-1">
                                        <span class="inline-block bg-stone-100 px-2 py-0.5 rounded text-xs">{{ $label }} ×{{ $item->quantity }}</span>
                                        @if($addonNames)
                                            <span class="text-stone-400 text-xs ml-1">+ {{ $addonNames }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            @else
                                <span class="text-stone-400">-</span>
                            @endif
                        </td>
                        <td class="px-2 py-3 text-stone-700 tabular-nums">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                        <td class="px-2 py-3 tabular-nums">
                            @if(($order->unique_code ?? 0) > 0)
                                <span class="text-amber-700">Rp {{ number_format($order->unique_code, 0, ',', '.') }}</span>
                            @else
                                <span class="text-stone-300">—</span>
                            @endif
                        </td>
                        <td class="px-2 py-3 text-emerald-700 font-semibold tabular-nums">Rp {{ number_format(($order->total ?? 0) + ($order->unique_code ?? 0), 0, ',', '.') }}</td>
                        <td class="px-2 py-3">
                            @php $isQris = strtolower($order->payment_method) === 'qris'; @endphp
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $isQris ? 'bg-stone-900 text-white' : 'bg-stone-100 text-stone-700' }}">
                                {{ $order->payment_method }}
                            </span>
                        </td>
                        <td class="px-2 py-3 text-stone-600 text-sm tabular-nums">{{ \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') }}</td>
                        <td class="px-2 py-3">
                            <button type="button" onclick="openModal('repModal{{ $order->id }}')" class="inline-flex items-center justify-center rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-xs font-medium px-3 py-1.5 min-h-[36px] transition-colors">Detail</button>

                            {{-- Detail modal --}}
                            <div id="repModal{{ $order->id }}" class="fixed inset-0 z-[200] hidden items-center justify-center p-4 bg-stone-900/50 backdrop-blur-sm" onclick="if(event.target===this)closeModal('repModal{{ $order->id }}')">
                                <div class="bg-white rounded-2xl border border-stone-200 w-full max-w-md max-h-[90vh] overflow-y-auto text-left">
                                    <div class="flex items-center justify-between px-6 py-4 border-b border-stone-100">
                                        <div>
                                            <div class="font-semibold text-stone-900">{{ $order->order_number }}</div>
                                            <div class="text-xs text-stone-400 mt-0.5">{{ $order->is_takeaway ? 'Take Away' : 'Meja '.$order->table_code }} · {{ \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') }}</div>
                                        </div>
                                        <button type="button" class="w-8 h-8 rounded-lg hover:bg-stone-100 flex items-center justify-center text-stone-500 text-xl leading-none" onclick="closeModal('repModal{{ $order->id }}')">&times;</button>
                                    </div>
                                    <div class="px-6 py-4">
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
                                        <div class="py-2.5 border-b border-stone-100 last:border-0">
                                            <div class="flex justify-between items-start gap-2">
                                                <span class="text-stone-900 font-medium">{{ $item->quantity }}× {{ $item->item_name ?? $item->menu?->name ?? '-' }}</span>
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

                                        <div class="mt-3 pt-3 border-t border-stone-200 space-y-1 text-sm">
                                            <div class="flex justify-between"><span class="text-stone-500">Subtotal</span><span class="tabular-nums">Rp {{ number_format($order->total, 0, ',', '.') }}</span></div>
                                            @if(($order->unique_code ?? 0) > 0)
                                            <div class="flex justify-between"><span class="text-amber-700">Fee</span><span class="tabular-nums text-amber-700">Rp {{ number_format($order->unique_code, 0, ',', '.') }}</span></div>
                                            @endif
                                            <div class="flex justify-between font-semibold text-stone-900 pt-1"><span>Total</span><span class="tabular-nums">Rp {{ number_format(($order->total ?? 0) + ($order->unique_code ?? 0), 0, ',', '.') }}</span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-10 px-2 text-center text-stone-500">Tidak ada data pesanan</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(method_exists($orders, 'links'))
        <div class="mt-5">
            {{ $orders->appends(request()->query())->links() }}
        </div>
    @endif
</div>

@push('scripts')
<script>
function openModal(id){ var m=document.getElementById(id); if(m){ m.classList.remove('hidden'); m.classList.add('flex'); } }
function closeModal(id){ var m=document.getElementById(id); if(m){ m.classList.add('hidden'); m.classList.remove('flex'); } }
document.addEventListener('keydown', function(e){ if(e.key==='Escape'){ document.querySelectorAll('[id^="repModal"]').forEach(function(m){ m.classList.add('hidden'); m.classList.remove('flex'); }); } });
</script>
@endpush
@endsection

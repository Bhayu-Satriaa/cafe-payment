@php $activeMenu = 'transactions'; @endphp

@extends('layouts.admin')

@section('header', 'Transaksi')

@section('content')
<div class="flex items-center justify-between mb-5 flex-wrap gap-3">
    <div>
        <h1 class="text-xl font-semibold text-stone-900">Riwayat Transaksi</h1>
        <p class="text-sm text-stone-500 mt-0.5">Semua transaksi dari seluruh restoran</p>
    </div>
    <a href="{{ route('superadmin.transactions.export', request()->query()) }}" class="inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">
        Download CSV
    </a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
    <div class="bg-white border border-stone-200/70 rounded-lg p-4">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Total Transaksi</div>
        <div class="text-2xl font-semibold text-stone-900 tabular-nums">{{ $summary['total'] ?? 0 }}</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Selesai</div>
        <div class="text-2xl font-semibold text-emerald-700 tabular-nums">{{ $summary['completed'] ?? 0 }}</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Pendapatan</div>
        <div class="text-xl font-semibold text-stone-900 tabular-nums">Rp {{ number_format($summary['revenue'] ?? 0, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4">
        <div class="text-xs font-medium text-stone-500 uppercase tracking-wider mb-1.5">Pending</div>
        <div class="text-2xl font-semibold text-stone-700 tabular-nums">{{ $summary['pending'] ?? 0 }}</div>
    </div>
</div>

<form method="GET" action="{{ route('superadmin.transactions') }}" class="bg-white border border-stone-200/70 rounded-lg p-5 mb-5">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2" for="date_from">Dari Tanggal</label>
            <input type="date" name="date_from" id="date_from" class="w-full border border-stone-200/70 rounded-xl px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]" value="{{ request('date_from') }}">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2" for="date_to">Sampai</label>
            <input type="date" name="date_to" id="date_to" class="w-full border border-stone-200/70 rounded-xl px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]" value="{{ request('date_to') }}">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2" for="payment_method">Metode Pembayaran</label>
            <select name="payment_method" id="payment_method" class="w-full border border-stone-200/70 rounded-xl px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                <option value="">Semua Metode</option>
                <option value="cash" {{ request('payment_method') == 'cash' ? 'selected' : '' }}>Tunai</option>
                <option value="qris" {{ request('payment_method') == 'qris' ? 'selected' : '' }}>QRIS</option>
                <option value="transfer" {{ request('payment_method') == 'transfer' ? 'selected' : '' }}>Transfer</option>
                <option value="debit" {{ request('payment_method') == 'debit' ? 'selected' : '' }}>Debit</option>
            </select>
        </div>
        <div class="flex gap-2 items-end col-span-full md:col-span-4">
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Filter</button>
            <a href="{{ route('superadmin.transactions') }}" class="inline-flex items-center justify-center rounded-lg border border-stone-200/70 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Reset</a>
        </div>
    </div>
</form>

<div class="bg-white border border-stone-200/70 rounded-lg p-5">
    <div class="overflow-x-auto -mx-2">
        <table class="w-full">
            <thead>
                <tr class="border-b border-stone-200/70">
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">No. Pesanan</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Status</th>
                    <th class="hidden sm:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Metode</th>
                    <th class="hidden md:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Pembayaran</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Total</th>
                    <th class="hidden lg:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Kode Unik</th>
                    <th class="hidden lg:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Gross</th>
                    <th class="hidden sm:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Meja</th>
                    <th class="hidden md:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Tanggal</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders ?? [] as $tx)
                @php
                $s = $tx->status ?? 'pending';
                $sb = match($s) {
                    'completed','success' => 'bg-emerald-50 text-emerald-700',
                    'cancelled' => 'bg-red-50 text-red-700',
                    'processing','preparing' => 'bg-stone-100 text-stone-700',
                    'ready' => 'bg-amber-50 text-amber-700',
                    default => 'bg-stone-100 text-stone-700',
                };
                $sl = match($s) {
                    'completed','success' => 'Selesai',
                    'cancelled' => 'Dibatalkan',
                    'processing' => 'Diproses',
                    'preparing' => 'Disiapkan',
                    'ready' => 'Siap',
                    default => 'Pending',
                };
                $pm = $tx->payment_method ?? '-';
                $pmLabel = match($pm) {
                    'cash' => 'Tunai',
                    'qris' => 'QRIS',
                    'transfer' => 'Transfer',
                    'debit' => 'Debit',
                    default => ucfirst($pm),
                };
                $ps = $tx->payment_status ?? 'unpaid';
                $psb = $ps === 'paid' || $ps === 'success' ? 'bg-emerald-50 text-emerald-700' : ($ps === 'failed' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700');
                $psl = match($ps) {
                    'paid','success' => 'Lunas',
                    'failed' => 'Gagal',
                    'refunded' => 'Refund',
                    default => 'Belum Bayar',
                };
                @endphp
                <tr class="border-b border-stone-100">
                    <td class="px-2 py-3 font-semibold theme-link">#{{ $tx->order_number ?? $tx->id }}</td>
                    <td class="px-2 py-3"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $sb }}">{{ $sl }}</span></td>
                    <td class="hidden sm:table-cell px-2 py-3"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-stone-700">{{ $pmLabel }}</span></td>
                    <td class="hidden md:table-cell px-2 py-3"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $psb }}">{{ $psl }}</span></td>
                    <td class="px-2 py-3 font-semibold text-stone-900 tabular-nums">Rp {{ number_format($tx->total ?? 0, 0, ',', '.') }}</td>
                    <td class="hidden lg:table-cell px-2 py-3 text-stone-500 text-sm font-mono tabular-nums">{{ $tx->unique_code ?? '-' }}</td>
                    <td class="hidden lg:table-cell px-2 py-3 font-semibold text-stone-900 tabular-nums">Rp {{ number_format(($tx->total ?? 0) + ($tx->unique_code ?? 0), 0, ',', '.') }}</td>
                    <td class="hidden sm:table-cell px-2 py-3 text-stone-600">{{ $tx->table?->code ?? $tx->table ?? '-' }}</td>
                    <td class="hidden md:table-cell px-2 py-3 text-stone-500 text-sm whitespace-nowrap tabular-nums">{{ $tx->created_at ? \Carbon\Carbon::parse($tx->created_at)->format('d/m/Y H:i') : '-' }}</td>
                    <td class="px-2 py-3">
                        <button type="button" class="inline-flex items-center justify-center rounded-lg border border-stone-200/70 text-stone-700 hover:bg-stone-50 text-xs font-medium px-3 py-1.5 min-h-[36px] transition-colors" onclick="openModal('txModal{{ $tx->id }}')">Detail</button>
                    </td>
                </tr>

                <div class="fixed inset-0 z-[200] hidden items-center justify-center p-4 bg-stone-900/50 backdrop-blur-sm" id="txModal{{ $tx->id }}">
                    <div class="bg-white rounded-lg border border-stone-200/70 max-w-[560px] w-full p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="text-base font-semibold text-stone-900">Detail Pesanan #{{ $tx->order_number ?? $tx->id }}</div>
                            <button type="button" class="w-8 h-8 rounded-lg hover:bg-stone-100 flex items-center justify-center text-stone-500 text-xl leading-none" onclick="closeModal('txModal{{ $tx->id }}')">&times;</button>
                        </div>
                        <div class="mb-3">
                            @php $items = $tx->items ?? $tx->orderItems ?? []; @endphp
                            @forelse($items as $item)
                            @php
                                $sizeDiff = 0;
                                if ($item->size && $item->menu && $item->menu->sizes) {
                                    foreach ($item->menu->sizes as $s) {
                                        if (($s['name'] ?? null) === $item->size) { $sizeDiff = (int) ($s['price_diff'] ?? 0); break; }
                                    }
                                }
                                $base = (int) ($item->price ?? 0) - $sizeDiff;
                            @endphp
                            <div class="py-2.5 border-b border-stone-100">
                                <div class="flex justify-between items-start gap-2">
                                    <span class="text-stone-900 font-medium">{{ $item->quantity ?? 1 }}× {{ $item->item_name ?? $item->menu?->name ?? '-' }}</span>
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
                            @empty
                            <div class="text-center py-6 text-stone-500">Tidak ada item</div>
                            @endforelse
                        </div>
                        <div class="flex justify-between pt-3 border-t border-stone-200/70">
                            <span class="text-stone-500 font-semibold">Total</span>
                            <span class="text-stone-900 font-bold text-lg tabular-nums">Rp {{ number_format($tx->total ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
                @empty
                <tr>
                    <td colspan="10" class="py-12 px-2 text-center text-stone-500">Tidak ada transaksi ditemukan</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(($orders ?? null) && $orders->hasPages())
    <div class="mt-5 pt-4 border-t border-stone-200/70">
        <div class="text-center mb-2 text-sm text-stone-500 tabular-nums">
            Menampilkan {{ $orders->firstItem() }} - {{ $orders->lastItem() }} dari {{ $orders->total() }} transaksi
        </div>
        <div class="flex items-center justify-center gap-1 flex-wrap">
            @if($orders->onFirstPage())
                <span class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-medium bg-stone-50 text-stone-300 border border-stone-200/70 cursor-not-allowed">«</span>
            @else
                <a href="{{ $orders->previousPageUrl() }}" class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-medium bg-white text-stone-700 border border-stone-200/70 hover:bg-stone-50 no-underline transition-colors">«</a>
            @endif

            @foreach($orders->getUrlRange(1, $orders->lastPage()) as $page => $url)
                @if($page == $orders->currentPage())
                    <span class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-semibold bg-stone-900 text-white border border-transparent">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-medium bg-white text-stone-700 border border-stone-200/70 hover:bg-stone-50 no-underline transition-colors">{{ $page }}</a>
                @endif
            @endforeach

            @if($orders->hasMorePages())
                <a href="{{ $orders->nextPageUrl() }}" class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-medium bg-white text-stone-700 border border-stone-200/70 hover:bg-stone-50 no-underline transition-colors">»</a>
            @else
                <span class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-medium bg-stone-50 text-stone-300 border border-stone-200/70 cursor-not-allowed">»</span>
            @endif
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
function openModal(id) {
    document.getElementById(id).classList.remove('hidden');
    document.getElementById(id).classList.add('flex');
}

function closeModal(id) {
    document.getElementById(id).classList.add('hidden');
    document.getElementById(id).classList.remove('flex');
}
</script>
@endpush
@endsection

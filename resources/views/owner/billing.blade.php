@php $activeMenu = 'billing'; @endphp
@extends('layouts.admin')

@section('title', 'Tagihan Platform')
@section('header', 'Tagihan Platform')
@section('subtitle', 'Riwayat dan pembayaran platform fee bulanan')

@section('content')

@php $canPay = $billingSetting && $billingSetting->qris_payload; @endphp

@if(!$canPay)
<div class="mb-5 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
    <span class="text-lg shrink-0 mt-0.5">⚠️</span>
    <span>QRIS pembayaran belum diatur oleh superadmin. Hubungi superadmin untuk mengatur QRIS billing terlebih dahulu.</span>
</div>
@endif

{{-- Stats --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    @php
    $unpaid   = $invoices->where('status','unpaid')->sum('amount');
    $pending  = $invoices->where('status','paid')->sum('amount');
    $verified = $invoices->where('status','verified')->sum('amount');
    @endphp
    <div class="bg-white border border-red-200 rounded-2xl p-5">
        <div class="text-xs font-medium text-red-500 uppercase tracking-wider mb-1">Belum Bayar</div>
        <div class="text-2xl font-semibold text-red-600 tabular-nums">Rp {{ number_format($unpaid, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-amber-200 rounded-2xl p-5">
        <div class="text-xs font-medium text-amber-600 uppercase tracking-wider mb-1">Menunggu Verifikasi</div>
        <div class="text-2xl font-semibold text-amber-700 tabular-nums">Rp {{ number_format($pending, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white border border-emerald-200 rounded-2xl p-5">
        <div class="text-xs font-medium text-emerald-600 uppercase tracking-wider mb-1">Terverifikasi</div>
        <div class="text-2xl font-semibold text-emerald-700 tabular-nums">Rp {{ number_format($verified, 0, ',', '.') }}</div>
    </div>
</div>

{{-- Invoice list --}}
<div class="bg-white border border-stone-200 rounded-2xl overflow-hidden">
    <div class="px-6 py-4 border-b border-stone-100">
        <h3 class="font-semibold text-stone-900">Daftar Tagihan</h3>
    </div>
    <div class="divide-y divide-stone-100">
        {{-- Bulan berjalan (preview, belum final) --}}
        <div class="px-6 py-4 flex items-center justify-between gap-4 bg-stone-50/60">
            <div class="flex-1 min-w-0">
                <div class="font-semibold text-stone-900">{{ $currentMonth->periodLabel() }} <span class="text-xs font-normal text-stone-400">(bulan berjalan)</span></div>
                <div class="text-xs text-stone-400 mt-0.5">Masih berjalan — tagihan final & pembayaran dibuka awal bulan depan</div>
            </div>
            <div class="text-right shrink-0">
                <div class="font-semibold text-stone-900 tabular-nums mb-1">Rp {{ number_format($currentMonth->amount, 0, ',', '.') }}</div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-stone-500">⏳ Berjalan</span>
            </div>
            <div class="shrink-0">
                <button type="button" disabled
                    class="inline-flex items-center rounded-full border border-stone-200 text-stone-300 text-xs font-medium px-4 py-2 min-h-[36px] cursor-not-allowed">
                    Belum bisa dibayar
                </button>
            </div>
        </div>

        @foreach($invoices as $invoice)
        <div class="px-6 py-4 flex items-center justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="font-semibold text-stone-900">{{ $invoice->periodLabel() }}</div>
                <div class="text-xs text-stone-400 mt-0.5">
                    @if($invoice->paid_at)Dikonfirmasi {{ $invoice->paid_at->diffForHumans() }}@endif
                    @if($invoice->verified_at) · Diverifikasi {{ $invoice->verified_at->diffForHumans() }}@endif
                </div>
            </div>
            <div class="text-right shrink-0">
                <div class="font-semibold text-stone-900 tabular-nums mb-1">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</div>
                @if($invoice->status === 'unpaid')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700">Belum Bayar</span>
                @elseif($invoice->status === 'paid')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700">Menunggu Verifikasi</span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">✓ Terverifikasi</span>
                @endif
            </div>
            <div class="shrink-0">
                @if($invoice->status === 'unpaid' && $canPay)
                <button type="button" onclick="showPayModal({{ $invoice->id }}, '{{ $invoice->periodLabel() }}', {{ $invoice->amount }})"
                    class="inline-flex items-center rounded-full bg-stone-900 hover:bg-stone-700 text-white text-xs font-medium px-4 py-2 min-h-[36px] transition-colors">
                    Bayar
                </button>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>

{{-- Pay Modal --}}
@if($canPay)
<script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>
<div id="payModal" class="fixed inset-0 z-50 items-center justify-center bg-stone-900/50 p-4" style="display:none">
    <div class="bg-white rounded-2xl border border-stone-200 p-6 max-w-sm w-full">
        <h3 class="font-semibold text-stone-900 text-base mb-1">Bayar Platform Fee</h3>
        <p id="payPeriod" class="text-xs text-stone-400 mb-4"></p>

        <div class="text-center mb-4">
            <div id="qrContainer" class="flex items-center justify-center w-56 h-56 mx-auto rounded-xl border border-stone-200 mb-3 bg-stone-50">
                <span class="text-stone-300 text-sm">Memuat QR...</span>
            </div>
            <div class="text-2xl font-bold text-stone-900 tabular-nums" id="payAmount"></div>
            <p class="text-xs text-stone-400 mt-1">Scan QR di atas untuk membayar</p>
        </div>

        @if($billingSetting->instructions)
        <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-xs text-amber-800 mb-4">
            {{ $billingSetting->instructions }}
        </div>
        @endif

        <div class="flex gap-3">
            <button type="button" onclick="closePayModal()" class="flex-1 rounded-full border border-stone-200 text-stone-700 text-sm font-medium py-2.5 min-h-[44px] hover:bg-stone-50 transition">Batal</button>
            <form id="payForm" method="POST" class="flex-1">
                @csrf
                <button type="submit" id="payBtn" class="w-full rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium py-2.5 min-h-[44px] transition">Saya Sudah Bayar</button>
            </form>
        </div>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
var currentInvoiceId = null;

async function showPayModal(id, period, amount) {
    currentInvoiceId = id;
    document.getElementById('payPeriod').textContent = 'Tagihan ' + period;
    document.getElementById('payAmount').textContent = 'Rp ' + amount.toLocaleString('id-ID');
    document.getElementById('payForm').action = '/owner/billing/' + id + '/pay';
    document.getElementById('payBtn').disabled = true;

    var container = document.getElementById('qrContainer');
    container.innerHTML = '<span class="text-stone-300 text-sm">Memuat QR...</span>';

    document.getElementById('payModal').style.display = 'flex';

    try {
        var resp = await fetch('/owner/billing/' + id + '/qr');
        var data = await resp.json();
        if (data.error) throw new Error(data.error);

        var canvas = document.createElement('canvas');
        await QRCode.toCanvas(canvas, data.qr, {
            width: 224,
            margin: 1,
            color: { dark: '#1c1917', light: '#ffffff' },
            errorCorrectionLevel: 'M',
            mode: 'byte'
        });
        canvas.style.width = '224px';
        canvas.style.height = '224px';
        canvas.className = 'rounded-lg';

        container.innerHTML = '';
        container.appendChild(canvas);
        document.getElementById('payBtn').disabled = false;
    } catch (e) {
        container.innerHTML = '<div class="text-center px-4"><p class="text-red-500 text-xs mb-2">Gagal memuat QR: ' + e.message + '</p><button onclick="showPayModal(' + id + ', document.getElementById(\'payPeriod\').textContent.replace(\'Tagihan \',\'\'), ' + amount + ')" class="text-xs text-stone-600 underline">Coba lagi</button></div>';
    }
}

function closePayModal() {
    document.getElementById('payModal').style.display = 'none';
    currentInvoiceId = null;
}
</script>
@endpush

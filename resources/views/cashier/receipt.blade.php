@extends('layouts.admin')

@section('title', 'Struk - ' . ($order->order_number ?? ''))
@section('header', 'Struk Pesanan')

@php $order = $order ?? null; @endphp

@push('styles')
<style>
/* Saat cetak, #receipt dipindah (via JS) ke <body> dalam #printRoot, lalu
   semua elemen lain disembunyikan dengan display:none. Pendekatan ini andal di
   Android/tablet — berbeda dengan trik visibility+position:absolute+filter yang
   sering menghasilkan halaman kosong. */
#printRoot { position: fixed; left: -10000px; top: 0; }
@media print {
    @page { margin: 8mm; }
    html, body { background: #fff !important; overflow: visible !important; height: auto !important; }
    body.printing > *:not(#printRoot) { display: none !important; }
    #printRoot { position: static !important; left: auto !important; top: auto !important; }
    #receipt {
        width: 100% !important;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        filter: none !important;
        -webkit-filter: none !important;
    }
}
</style>
@endpush

@section('content')
@if(!$order)
<div class="text-center py-12 px-6 text-stone-500">
    <p>Data pesanan tidak tersedia</p>
</div>
@else
<div class="print-wrapper max-w-sm mx-auto">
    @include('partials.receipt-content')

    <div class="no-print text-center mt-5 mb-6">
        <button onclick="printReceipt()" class="inline-flex items-center justify-center rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-6 py-3 min-h-[44px] transition-colors">🖨️ Cetak Struk</button>
        <a href="{{ route('cashier.dashboard') }}" class="ml-2 inline-flex items-center justify-center rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium px-6 py-3 min-h-[44px] transition-colors">Kembali</a>
    </div>
</div>
@endif

@push('scripts')
<script>
// Cetak: pindahkan #receipt ke <body> (#printRoot) lalu sembunyikan elemen lain
// dengan display:none (lihat CSS @media print). Andal di Android/tablet.
function printReceipt() {
    var receipt = document.getElementById('receipt');
    if (!receipt) return;

    var placeholder = document.createComment('receipt-pos');
    receipt.parentNode.insertBefore(placeholder, receipt);
    var root = document.createElement('div');
    root.id = 'printRoot';
    root.appendChild(receipt);
    document.body.appendChild(root);
    document.body.classList.add('printing');

    var restored = false;
    function restore() {
        if (restored) return;
        restored = true;
        if (placeholder.parentNode) {
            placeholder.parentNode.insertBefore(receipt, placeholder);
            placeholder.remove();
        }
        if (root.parentNode) root.remove();
        document.body.classList.remove('printing');
        window.removeEventListener('afterprint', restore);
    }
    // Pulihkan DOM HANYA via afterprint (focus memicu restore terlalu dini di
    // Android -> isolasi lepas sebelum print).
    window.addEventListener('afterprint', restore);

    setTimeout(function() { window.print(); }, 60);
}

@if(request('autoprint'))
window.addEventListener('load', function() { setTimeout(printReceipt, 400); });
@endif
</script>
@endpush
@endsection

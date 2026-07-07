<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk - {{ $order->order_number ?? '' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: #f5f5f4; }
        @media print {
            /* Halaman standalone (hanya struk) -> cetak apa adanya, mengikuti
               lebar kertas. Tanpa trik isolasi yang bermasalah di Android. */
            @page { margin: 5mm; }
            html, body { background: #fff !important; margin: 0; }
            body { display: block !important; padding: 0 !important; min-height: 0 !important; }
            #receiptWrap { max-width: none !important; width: 100% !important; margin: 0 !important; }
            .no-print { display: none !important; }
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
</head>
<body class="min-h-screen flex flex-col items-center py-8 px-4">
@if($order)
<div id="receiptWrap" class="w-full max-w-sm">
    @include('partials.receipt-content')
</div>

<div class="no-print text-center mt-5 mb-6 flex justify-center gap-2">
    <button onclick="window.print()" class="inline-flex items-center justify-center rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-6 py-3 transition-colors">🖨️ Cetak</button>
    <button onclick="window.close()" class="inline-flex items-center justify-center rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium px-6 py-3 transition-colors">Tutup</button>
</div>

@if(request('autoprint'))
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 350); });</script>
@endif
@else
<p class="text-stone-500 py-12">Data pesanan tidak tersedia</p>
@endif
</body>
</html>

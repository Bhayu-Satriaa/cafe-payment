<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk - {{ $order->order_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        body { background: #f5f5f4; }
        @media print {
            /* Halaman standalone -> cetak apa adanya, mengikuti lebar kertas. */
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

<div id="receiptWrap" class="w-full max-w-sm">
    @include('partials.receipt-content')

    <div class="no-print text-center mt-5 mb-6 flex justify-center gap-2 flex-wrap">
        <button onclick="window.print()" class="inline-flex items-center justify-center rounded-full bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-3 transition-colors">
            🖨️ Cetak / PDF
        </button>
        <button id="downloadImgBtn" onclick="downloadImage()" class="inline-flex items-center justify-center rounded-full border border-stone-900 text-stone-900 hover:bg-stone-100 text-sm font-medium px-5 py-3 transition-colors">
            🖼️ Simpan Gambar
        </button>
        <a href="{{ route('order.status', $order->order_number) }}" class="inline-flex items-center justify-center rounded-full border border-stone-200 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-3 transition-colors">
            ← Kembali
        </a>
    </div>

<script>
async function downloadImage() {
    var btn = document.getElementById('downloadImgBtn');
    btn.textContent = '⏳ Memproses...';
    btn.disabled = true;

    try {
        var receipt = document.getElementById('receipt');
        var canvas = await html2canvas(receipt, {
            scale: 2,
            backgroundColor: '#ffffff',
            useCORS: true,
            logging: false,
        });
        var link = document.createElement('a');
        link.download = 'struk-{{ $order->order_number }}.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    } catch(e) {
        alert('Gagal mengunduh gambar. Coba gunakan Cetak / PDF.');
    }

    btn.textContent = '🖼️ Simpan Gambar';
    btn.disabled = false;
}
</script>
</div>

</body>
</html>

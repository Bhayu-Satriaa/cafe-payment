<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Thermal - {{ $order->order_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.4;
            color: #000;
            background: #fff;
            width: 80mm;
            margin: 0 auto;
            padding: 2mm;
        }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .text-large { font-size: 14px; }
        
        .divider {
            border-top: 1px dashed #000;
            margin: 3mm 0;
        }
        
        .divider-thick {
            border-top: 2px solid #000;
            margin: 3mm 0;
        }
        
        .row {
            display: flex;
            justify-content: space-between;
            margin: 1mm 0;
        }
        
        .item-row {
            margin: 1.5mm 0;
        }
        
        .item-name {
            font-weight: bold;
        }
        
        .item-detail {
            font-size: 10px;
            color: #333;
            margin-left: 5mm;
        }
        
        .footer {
            margin-top: 5mm;
            font-size: 10px;
        }
        
        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }
            
            body {
                width: 80mm;
                margin: 0;
                padding: 2mm;
            }
            
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 10mm; text-align: center;">
        <button onclick="window.print()" style="padding: 5mm 10mm; font-size: 14px; cursor: pointer;">
            🖨️ Cetak Struk Thermal
        </button>
        <br><br>
        <small>Gunakan kertas 80mm (thermal printer)</small>
    </div>

    <div class="text-center">
        <div class="text-bold text-large">{{ $siteName ?? 'Cafe' }}</div>
        <div>Struk Pembayaran</div>
    </div>
    
    <div class="divider"></div>
    
    <div class="row">
        <span>No. Order</span>
        <span class="text-bold">{{ $order->order_number }}</span>
    </div>
    <div class="row">
        <span>Meja</span>
        <span>{{ $order->is_takeaway ? 'Take Away' : $order->table_code }}</span>
    </div>
    <div class="row">
        <span>Tanggal</span>
        <span>{{ $order->created_at->format('d/m/Y H:i') }}</span>
    </div>
    <div class="row">
        <span>Kasir</span>
        <span>{{ $order->user?->name ?? '-' }}</span>
    </div>
    @if($order->customer_name)
    <div class="row">
        <span>Pelanggan</span>
        <span>{{ $order->customer_name }}</span>
    </div>
    @endif
    
    <div class="divider"></div>
    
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
    <div class="item-row">
        <div class="row">
            <span class="item-name">{{ $item->quantity }}x {{ $item->item_name ?? $item->menu?->name ?? '—' }}</span>
            <span>Rp{{ number_format($base * $item->quantity, 0, ',', '.') }}</span>
        </div>
        
        @if($item->size)
        <div class="item-detail">Ukuran: {{ $item->size }}</div>
        @endif
        @if($item->temperature)
        <div class="item-detail">{{ $item->temperature === 'hot' ? 'Hot' : 'Cold' }}</div>
        @endif
        @if($item->sugar_level)
        <div class="item-detail">{{ $item->sugar_level === 'normal' ? 'Normal Sugar' : ($item->sugar_level === 'less' ? 'Less Sugar' : 'No Sugar') }}</div>
        @endif
        
        @if($item->addons->count() > 0)
        @foreach($item->addons as $addon)
        <div class="item-detail">+ {{ $addon->name }} Rp{{ number_format($addon->price, 0, ',', '.') }}</div>
        @endforeach
        @endif
        
        @if($item->item_notes)
        <div class="item-detail">Catatan: {{ $item->item_notes }}</div>
        @endif
    </div>
    @endforeach
    
    @if($order->notes)
    <div class="item-detail" style="margin-top: 2mm;">
        Catatan: {{ $order->notes }}
    </div>
    @endif
    
    <div class="divider"></div>
    
    <div class="row">
        <span>Subtotal</span>
        <span>Rp{{ number_format($order->total, 0, ',', '.') }}</span>
    </div>
    @if($order->unique_code > 0)
    <div class="row">
        <span>Fee</span>
        <span>Rp{{ number_format($order->unique_code, 0, ',', '.') }}</span>
    </div>
    @endif
    
    <div class="divider-thick"></div>
    
    <div class="row text-bold text-large">
        <span>TOTAL</span>
        <span>Rp{{ number_format($order->total + $order->unique_code, 0, ',', '.') }}</span>
    </div>
    
    <div class="divider-thick"></div>
    
    <div class="row">
        <span>Pembayaran</span>
        <span>{{ $order->payment_method === 'qris' ? 'QRIS' : 'Tunai' }}</span>
    </div>
    <div class="row">
        <span>Status</span>
        <span class="text-bold">Lunas</span>
    </div>
    
    <div class="divider"></div>
    
    <div class="footer text-center">
        <div>Terima kasih telah berbelanja</div>
        <div>{{ $order->created_at->format('d M Y H:i') }}</div>
        @if(!empty($siteOwner?->cafe_address))
        <div style="margin-top: 2mm;">{{ $siteOwner->cafe_address }}</div>
        @endif
        @if(!empty($siteOwner?->cafe_wifi))
        <div>WiFi: {{ $siteOwner->cafe_wifi }}</div>
        @endif
    </div>
    
    <div style="margin-top: 5mm; text-align: center;">
        <small>***</small>
    </div>
</body>
</html>

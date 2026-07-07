<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - {{ $siteName ?? 'Cafe' }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #333;
            padding: 20mm;
        }
        
        .header {
            text-align: center;
            margin-bottom: 15mm;
            padding-bottom: 10mm;
            border-bottom: 2px solid #333;
        }
        
        .header h1 {
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .header p {
            color: #666;
        }
        
        .summary {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15mm;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .summary-box {
            flex: 1;
            min-width: 120px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
        }
        
        .summary-box .label {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
        }
        
        .summary-box .value {
            font-size: 16px;
            font-weight: bold;
            margin-top: 5px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15mm;
        }
        
        th, td {
            padding: 8px 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 11px;
        }
        
        th {
            background-color: #f5f5f5;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10px;
            color: #666;
        }
        
        tr:nth-child(even) {
            background-color: #fafafa;
        }
        
        .text-right {
            text-align: right;
        }
        
        .footer {
            margin-top: 20mm;
            padding-top: 10mm;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #666;
            text-align: center;
        }
        
        @media print {
            @page {
                size: A4;
                margin: 15mm;
            }
            
            body {
                padding: 0;
            }
            
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 20px; font-size: 14px; cursor: pointer; background: #333; color: #fff; border: none; border-radius: 5px;">
            🖨️ Cetak / Simpan PDF
        </button>
        <p style="margin-top: 10px; color: #666;">Gunakan "Save as PDF" di dialog print untuk export ke PDF</p>
    </div>

    <div class="header">
        <h1>{{ $siteName ?? 'Cafe' }}</h1>
        <p>Laporan Keuangan</p>
        <p>{{ $dateFrom ?? 'Semua waktu' }} - {{ $dateTo ?? 'Sekarang' }}</p>
    </div>

    <div class="summary">
        <div class="summary-box">
            <div class="label">Total Pesanan</div>
            <div class="value">{{ $summary['total_orders'] ?? 0 }}</div>
        </div>
        <div class="summary-box">
            <div class="label">Pendapatan</div>
            <div class="value">Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="summary-box">
            <div class="label">Platform Fee</div>
            <div class="value">Rp {{ number_format($summary['total_fee'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="summary-box">
            <div class="label">Gross Revenue</div>
            <div class="value">Rp {{ number_format($summary['gross_revenue'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="summary-box">
            <div class="label">Rata-rata/Order</div>
            <div class="value">Rp {{ number_format($summary['avg_order'] ?? 0, 0, ',', '.') }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>No. Order</th>
                <th>Meja</th>
                <th>Items</th>
                <th class="text-right">Total</th>
                <th class="text-right">Fee</th>
                <th class="text-right">Gross</th>
                <th>Metode</th>
                <th>Tanggal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orders as $order)
            <tr>
                <td>{{ $order->order_number }}</td>
                <td>{{ $order->table?->code ?? '-' }}</td>
                <td>
                    @foreach($order->items as $item)
                        {{ $item->item_name ?? $item->menu?->name ?? '-' }} ×{{ $item->quantity }}@if(!$loop->last), @endif
                    @endforeach
                </td>
                <td class="text-right">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($order->unique_code ?? 0, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format(($order->total ?? 0) + ($order->unique_code ?? 0), 0, ',', '.') }}</td>
                <td>{{ ucfirst($order->payment_method) }}</td>
                <td>{{ \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p>Dicetak pada: {{ now()->format('d M Y H:i:s') }}</p>
        <p>{{ $siteName ?? 'Cafe' }} - {{ $siteOwner->cafe_address ?? '' }}</p>
    </div>
</body>
</html>

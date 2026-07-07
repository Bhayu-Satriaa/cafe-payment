@extends('layouts.app')

@section('title', 'Status '.$order->order_number)

@push('styles')
<style>
.status-stripe-active { background: rgba(var(--app-r),var(--app-g),var(--app-b),1); }
.step-dot-active { background: rgba(var(--app-r),var(--app-g),var(--app-b),1); border-color: rgba(var(--app-r),var(--app-g),var(--app-b),1); }
.step-dot-current {
    animation: step-pulse 1.6s ease infinite;
}
@keyframes step-pulse {
    0%   { box-shadow: 0 0 0 0 rgba(var(--app-r),var(--app-g),var(--app-b),0.45); }
    70%  { box-shadow: 0 0 0 8px rgba(var(--app-r),var(--app-g),var(--app-b),0); }
    100% { box-shadow: 0 0 0 0 rgba(var(--app-r),var(--app-g),var(--app-b),0); }
}
.step-line-done { background: rgba(var(--app-r),var(--app-g),var(--app-b),0.5); }
</style>
@endpush

@section('content')
@php
$tableLabel = $order->is_takeaway ? 'Take Away' : 'Meja '.$order->table_code;
$isActive = $order->status !== 'cancelled' && $order->status !== 'completed';
$isUnpaid = $order->payment_status === 'unpaid';
$isAwaitingVerification = $order->payment_status === 'awaiting_verification';
$isPaid = $order->payment_status === 'paid';

$steps = [
    ['id' => 'pending',   'label' => 'Diterima'],
    ['id' => 'preparing', 'label' => 'Disiapkan'],
    ['id' => 'ready',     'label' => 'Siap'],
    ['id' => 'completed', 'label' => 'Selesai'],
];
$stepOrder = ['pending' => 0, 'preparing' => 1, 'ready' => 2, 'completed' => 3];
$curStep = $stepOrder[$order->status] ?? 0;
@endphp

<main class="min-h-screen bg-stone-50 pb-16">

    {{-- Header --}}
    <header class="bg-white border-b border-stone-200/70 sticky top-0 z-10">
        <div class="max-w-lg mx-auto px-5 py-4 flex items-center justify-between">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                @if($siteLogoUrl)
                <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="w-8 h-8 rounded-full object-cover border border-stone-200/70">
                @else
                <span class="w-8 h-8 rounded-full app-theme-bg flex items-center justify-center text-white text-sm font-semibold shrink-0">{{ $siteInitial }}</span>
                @endif
                <span class="font-semibold text-stone-900 text-sm tracking-tight">{{ $siteName }}</span>
            </a>
            <span class="text-xs text-stone-400">{{ $tableLabel }}</span>
        </div>
    </header>

    <div class="max-w-lg mx-auto px-4 sm:px-6 py-5 space-y-4">

        {{-- Status Banner --}}
        <div class="rounded-lg bg-white border border-stone-200/70 overflow-hidden">

            {{-- Color stripe at top --}}
            <div class="h-1.5
                @if($order->status === 'cancelled') bg-red-400
                @elseif($order->status === 'completed') bg-emerald-500
                @else status-stripe-active @endif"></div>

            <div class="px-6 pt-6 pb-5 text-center">
                <div class="w-14 h-14 rounded-lg mx-auto mb-4 flex items-center justify-center text-2xl
                    @if($order->status === 'cancelled') bg-red-50 border border-red-200/70
                    @elseif($order->status === 'completed') bg-emerald-50 border border-emerald-200/70
                    @elseif($order->status === 'ready') bg-emerald-50 border border-emerald-200/70
                    @else bg-stone-50 border border-stone-100 @endif">
                    @if($order->status === 'cancelled') ❌
                    @elseif($order->status === 'completed') ✅
                    @elseif($order->status === 'ready') 🔔
                    @elseif($order->status === 'preparing') 👨‍🍳
                    @else ⏳
                    @endif
                </div>

                <p class="text-xs uppercase tracking-[0.18em] font-semibold
                    @if($order->status === 'cancelled') text-red-500
                    @elseif($order->status === 'completed' || $order->status === 'ready') text-emerald-600
                    @else app-theme-text @endif">
                    @if($order->status === 'cancelled') Dibatalkan
                    @elseif($order->status === 'completed') Selesai
                    @elseif($order->status === 'ready') Siap diambil
                    @elseif($order->status === 'preparing') Sedang disiapkan
                    @else Pesanan diterima @endif
                </p>

                <h1 class="mt-1.5 text-xl font-semibold text-stone-900">
                    @if($order->status === 'cancelled') Pesanan dibatalkan
                    @elseif($order->status === 'completed') Pesanan selesai
                    @elseif($order->status === 'ready') Pesananmu sudah siap!
                    @elseif($order->status === 'preparing') Pesananmu sedang dibuat
                    @else Menunggu pembayaran @endif
                </h1>
                <p class="mt-2 font-mono text-stone-400 text-sm tracking-wider">{{ $order->order_number }}</p>
            </div>

            {{-- Progress Stepper (active orders only) --}}
            @if($isActive)
            <div class="px-4 sm:px-6 pb-6">
                <div class="relative flex items-start justify-between">
                    {{-- Background line --}}
                    <div class="absolute left-3.5 right-3.5 top-3.5 h-[2px] bg-stone-100 -translate-y-1/2 z-0"></div>

                    @foreach($steps as $i => $step)
                    @php
                        $sIndex = $stepOrder[$step['id']] ?? 99;
                        $isDone = $sIndex < $curStep;
                        $isCurrent = $sIndex === $curStep;
                    @endphp
                    <div class="relative z-10 flex flex-col items-center gap-1.5 w-1/4">
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center text-xs font-semibold border-2 transition-all
                            @if($isCurrent) step-dot-active text-white step-dot-current
                            @elseif($isDone) border-emerald-400 bg-emerald-400 text-white
                            @else border-stone-200 bg-white text-stone-300 @endif">
                            @if($isDone)
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            @else
                            {{ $i + 1 }}
                            @endif
                        </div>
                        <span class="text-[10px] sm:text-xs font-medium leading-tight text-center
                            @if($isCurrent) app-theme-text
                            @elseif($isDone) text-stone-500
                            @else text-stone-300 @endif">
                            {{ $step['label'] }}
                        </span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif
        @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        {{-- Payment Section --}}
        @if($isActive && !$isPaid)
        <section id="paymentCard" class="rounded-2xl border border-stone-200 bg-white p-5">
            @if($order->payment_method === 'qris')
                <h2 class="text-xs uppercase tracking-[0.2em] text-stone-400 font-medium mb-4 text-center">Pembayaran QRIS</h2>

                @if($isAwaitingVerification)
                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 text-center">
                        <p class="text-2xl mb-2">⏱</p>
                        <p class="font-semibold text-amber-900 text-sm">Menunggu verifikasi kasir</p>
                        <p class="text-amber-700/80 text-xs mt-1">Pembayaran sedang diverifikasi.</p>
                    </div>
                @else
                    {{-- Timer --}}
                    <div class="text-center mb-5">
                        <p class="text-xs uppercase tracking-[0.2em] text-stone-400 font-medium">Bayar sebelum</p>
                        <p id="timer" class="mt-2 text-4xl font-light text-stone-900 tabular-nums">--:--</p>
                        <p class="text-xs text-stone-400 mt-1">Pesanan batal otomatis jika tidak dibayar</p>
                    </div>

                    {{-- QR Code --}}
                    <div class="flex justify-center mb-5">
                        <div id="qrContainer" class="inline-flex items-center justify-center bg-white p-4 rounded-2xl border border-stone-200 min-w-[220px] min-h-[220px]">
                            <div class="text-center">
                                <div class="w-7 h-7 border-2 border-stone-200 border-t-stone-900 rounded-full animate-spin mx-auto mb-2"></div>
                                <p class="text-xs text-stone-400">Memuat QR…</p>
                            </div>
                        </div>
                    </div>

                    {{-- Download QR --}}
                    <div class="text-center mb-5">
                        <button id="downloadQRBtn" onclick="downloadQR()" class="hidden rounded-full border border-stone-200 text-stone-600 px-4 py-2 text-xs font-medium hover:bg-stone-50 transition">
                            Download QRIS
                        </button>
                    </div>

                    {{-- Amount --}}
                    <div class="border-t border-stone-100 pt-4 text-center">
                        <p class="text-xs text-stone-400 font-medium mb-1">Total pembayaran</p>
                        <p class="text-3xl font-light text-stone-900 tabular-nums">Rp{{ number_format($order->total + $order->unique_code, 0, ',', '.') }}</p>
                        <div class="flex justify-center gap-2 mt-2.5 flex-wrap">
                            <span class="bg-stone-100 px-3 py-1 rounded-full text-xs text-stone-500">Rp{{ number_format($order->total, 0, ',', '.') }}</span>
                            <span class="bg-stone-100 px-3 py-1 rounded-full text-xs text-stone-500">+Rp{{ $order->unique_code }} fee</span>
                        </div>
                    </div>

                    {{-- Confirm Button --}}
                    <form action="{{ route('order.confirmPayment', $order->id) }}" method="POST" class="mt-5">
                        @csrf
                        <button type="submit" class="w-full rounded-full app-theme-btn py-3.5 text-sm font-semibold transition" onclick="return confirm('Sudah bayar?')">
                            Saya sudah bayar
                        </button>
                    </form>
                @endif
            @else
                {{-- Cash Payment --}}
                <h2 class="text-xs uppercase tracking-[0.2em] text-stone-400 font-medium mb-4 text-center">Bayar di kasir</h2>

                @if($order->payment_expires_at)
                <div class="text-center mb-5">
                    <p class="text-xs text-stone-400 font-medium">Bayar sebelum</p>
                    <p id="timer" class="mt-2 text-4xl font-light text-stone-900 tabular-nums">--:--</p>
                    <p class="text-[11px] text-stone-400 mt-1">Batal otomatis jika lewat waktu</p>
                </div>
                @endif

                <div class="bg-stone-50 rounded-xl p-5 text-center">
                    <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center text-2xl mx-auto mb-3 border border-stone-200">💵</div>
                    <p class="text-xs text-stone-500 mb-4">Tunjukkan nomor pesanan ke kasir</p>
                    <div class="bg-white border border-stone-200 rounded-xl p-4 max-w-xs mx-auto">
                        <p class="text-xs text-stone-400 mb-1">Nomor pesanan</p>
                        <p class="text-lg font-mono font-semibold text-stone-900 tracking-wider">{{ $order->order_number }}</p>
                        <div class="border-t border-stone-100 my-3"></div>
                        <p class="text-xs text-stone-400">Total bayar</p>
                        <p class="text-lg font-semibold text-stone-900 tabular-nums">Rp{{ number_format($order->total + $order->unique_code, 0, ',', '.') }}</p>
                    </div>
                </div>
            @endif

            {{-- Cancel Order --}}
            @if($isUnpaid)
            <form action="{{ route('order.cancel', $order->id) }}" method="POST" onsubmit="return confirm('Yakin batalkan?')" class="mt-4 pt-4 border-t border-stone-100">
                @csrf
                <button type="submit" class="w-full rounded-full border border-stone-200 text-stone-500 py-3 text-sm font-medium hover:bg-red-50 hover:text-red-600 hover:border-red-200 transition">
                    Batalkan pesanan
                </button>
            </form>
            @endif
        </section>
        @endif

        {{-- Order Details --}}
        <section class="rounded-2xl border border-stone-200 bg-white p-5">
            <div class="flex items-baseline justify-between mb-4">
                <h2 class="text-xs uppercase tracking-[0.2em] text-stone-400 font-medium">Detail pesanan</h2>
                <p class="text-xs text-stone-400">{{ $order->created_at->format('d M Y, H:i') }}</p>
            </div>

            <div class="space-y-0.5">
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
                <div class="py-3 border-b border-stone-100 last:border-0">
                    <div class="flex justify-between items-start gap-2">
                        <span class="font-medium text-stone-900 text-sm">{{ $item->quantity }}× {{ $item->item_name ?? $item->menu?->name ?? '-' }}</span>
                        <span class="font-semibold text-stone-900 tabular-nums ml-4 shrink-0 text-sm">Rp{{ number_format($base, 0, ',', '.') }}</span>
                    </div>
                    @if($item->temperature || $item->sugar_level)
                    <div class="flex flex-wrap gap-1 mt-1.5">
                        @if($item->temperature)<span class="text-xs px-2 py-0.5 rounded-full font-medium {{ $item->temperature === 'hot' ? 'bg-red-50 text-red-700' : 'bg-blue-50 text-blue-700' }}">{{ $item->temperature === 'hot' ? '🔥 Hot' : '❄️ Cold' }}</span>@endif
                        @if($item->sugar_level)<span class="text-xs px-2 py-0.5 rounded-full font-medium {{ $item->sugar_level === 'normal' ? 'bg-stone-100 text-stone-600' : 'bg-amber-50 text-amber-700' }}">🍬 {{ $item->sugar_level === 'normal' ? 'Normal Sugar' : ($item->sugar_level === 'less' ? 'Less Sugar' : 'No Sugar') }}</span>@endif
                    </div>
                    @endif
                    @include('partials.item-breakdown', ['item' => $item])
                    @if($item->item_notes)
                    <p class="text-xs text-amber-700 mt-1 italic">📝 {{ $item->item_notes }}</p>
                    @endif
                </div>
                @endforeach
            </div>

            @if($order->notes)
            <p class="text-sm text-stone-500 italic mt-3">📝 {{ $order->notes }}</p>
            @endif

            <div class="flex justify-between py-3 mt-2 border-b border-dashed border-stone-100">
                <span class="text-sm text-stone-500">Subtotal</span>
                <span class="text-sm text-stone-900 tabular-nums">Rp{{ number_format($order->total, 0, ',', '.') }}</span>
            </div>

            @if($order->unique_code > 0)
            <div class="flex justify-between py-3 border-b border-dashed border-stone-100">
                <span class="text-sm text-stone-500">Fee</span>
                <span class="text-sm text-stone-500 tabular-nums">+Rp{{ number_format($order->unique_code, 0, ',', '.') }}</span>
            </div>
            @endif

            <div class="flex justify-between pt-4 mt-1 border-t-2 border-stone-900">
                <span class="font-semibold text-stone-900">Total bayar</span>
                <span class="text-lg font-bold text-stone-900 tabular-nums">Rp{{ number_format($order->total + $order->unique_code, 0, ',', '.') }}</span>
            </div>
        </section>

        {{-- Cancelled: Countdown redirect --}}
        @if($order->status === 'cancelled' && !$isPaid)
        <section class="rounded-2xl border border-red-200 bg-red-50 p-5 text-center">
            <p class="text-sm font-medium text-red-700">Kembali dalam <span id="countdown">10</span> detik</p>
            <a href="{{ $order->menu_url }}" class="inline-block mt-3 rounded-full app-theme-btn px-5 py-2.5 text-sm font-semibold transition">
                Pesan Lagi
            </a>
        </section>
        @endif

        {{-- Download Receipt (completed orders) --}}
        @if($order->status === 'completed')
        <div>
            <a href="{{ route('order.receipt.public', $order) }}" target="_blank"
               class="block w-full text-center rounded-full border border-stone-200 text-stone-700 py-3.5 text-sm font-medium hover:bg-stone-50 transition">
                🧾 Simpan Struk
            </a>
        </div>
        @endif

        {{-- Pesan Lagi --}}
        @if($order->status !== 'cancelled' && !$isUnpaid)
        <div>
            <a href="{{ $order->menu_url }}" class="block w-full text-center rounded-full app-theme-btn py-3.5 text-sm font-semibold transition">
                Pesan lagi
            </a>
            <p class="text-center text-xs text-stone-400 mt-2.5">
                {{ $order->is_takeaway ? 'Pesan lagi untuk take away' : 'Tambah pesanan untuk meja '.$order->table_code }}
            </p>
        </div>
        @endif
    </div>
</main>
@endsection

@push('scripts')
{{-- Audio Unlock (one-time, same pattern as admin layout) --}}
<script>
(function() {
    if (localStorage.getItem('cafe_cust_audio_ok')) return;
    var banner = document.getElementById('custAudioBanner');
    if (banner) banner.classList.remove('hidden');

    window._custUnlockAudio = function() {
        var a = new Audio('/sounds/notification.mp3');
        a.volume = 0.001;
        var p = a.play();
        if (p) p.then(function() { a.pause(); a.volume = 1; localStorage.setItem('cafe_cust_audio_ok', '1'); if (banner) banner.classList.add('hidden'); }).catch(function(){});
        if ('Notification' in window && Notification.permission !== 'granted' && Notification.permission !== 'denied') {
            Notification.requestPermission();
        }
    };
})();
</script>

{{-- Audio Unlock Banner --}}
<div id="custAudioBanner" class="hidden fixed top-0 left-0 right-0 z-50 bg-amber-50 border-b border-amber-200 px-4 py-3 text-center">
    <button onclick="window._custUnlockAudio && window._custUnlockAudio()" class="text-sm font-semibold text-amber-900 underline underline-offset-2">
        🔔 Tap di sini untuk aktifkan notifikasi pesanan
    </button>
</div>

{{-- Ready Notification Overlay --}}
<div id="readyOverlay" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-6">
    <div class="bg-white rounded-3xl max-w-sm w-full p-8 text-center shadow-2xl animate-bounce-in">
        <div class="text-6xl mb-4">🔔</div>
        <h2 class="text-2xl font-bold text-stone-900 mb-2">Pesananmu sudah siap!</h2>
        <p class="text-stone-500 text-sm mb-1">Ambil pesananmu di counter</p>
        <p class="font-mono text-stone-400 text-sm mb-6">{{ $order->order_number }}</p>
        <button onclick="document.getElementById('readyOverlay').classList.add('hidden')" class="w-full rounded-full app-theme-btn py-3.5 text-sm font-semibold transition">
            OK, Siap!
        </button>
    </div>
</div>
<style>
@keyframes bounce-in { 0%{transform:scale(.8);opacity:0} 60%{transform:scale(1.05)} 100%{transform:scale(1);opacity:1} }
.animate-bounce-in { animation: bounce-in .4s ease-out; }
</style>

{{-- Timer & Polling --}}
<script>
(function() {
    var expires = @json($order->payment_expires_at ? $order->payment_expires_at->timestamp : null);
    var checkUrl = '/order/{{ $order->id }}/check-payment';
    var mejaUrl = '{{ $order->menu_url }}';
    var currentStatus = '{{ $order->status }}';
    var currentPaymentStatus = '{{ $order->payment_status }}';
    var isActive = {{ $isActive ? 'true' : 'false' }};
    var isUnpaid = {{ $isUnpaid ? 'true' : 'false' }};

    if (!isActive) return;

    if (expires && isUnpaid && currentPaymentStatus !== 'awaiting_verification' && currentPaymentStatus !== 'paid') {
        var now = Math.floor(Date.now() / 1000);
        if (now >= expires) { handleExpired(); }
        else { updateTimer(); timerInterval = setInterval(updateTimer, 1000); }
    }

    var isPolling = false;
    setInterval(pollStatus, 5000);

    function handleExpired() {
        var el = document.getElementById('statusSection');
        if (el) el.innerHTML = '<div class="text-center py-8"><div class="text-3xl mb-2">⏰</div><p class="font-medium text-stone-700">QRIS telah kedaluwarsa</p><p class="text-sm text-stone-500 mt-1">Silakan buat pesanan baru</p></div>';
    }

    function updateTimer() {
        var el = document.getElementById('timer');
        if (!el || !expires) return;
        var now = Math.floor(Date.now()/1000);
        var diff = expires - now;
        if (diff <= 0) { handleExpired(); return; }
        var m = Math.floor(diff/60), s = diff%60;
        el.textContent = String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');
    }

    function playReadySound() {
        var a = new Audio('/sounds/notification.mp3');
        a.volume = 1;
        a.play().catch(function(){});
    }

    function showReadyNotification() {
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification('🔔 Pesanan Siap!', {
                body: 'Pesananmu {{ $order->order_number }} sudah siap diambil!',
                icon: '/favicon.ico',
                tag: 'order-ready-{{ $order->id }}',
                renotify: true,
                requireInteraction: true,
            });
        }
    }

    function showReadyOverlay() {
        var overlay = document.getElementById('readyOverlay');
        if (overlay) overlay.classList.remove('hidden');
    }

    function pollStatus() {
        if (isPolling) return;
        isPolling = true;
        fetch(checkUrl).then(function(r){return r.json()}).then(function(d){
            if (d.payment_status==='paid' && currentPaymentStatus!=='paid') { location.reload(); }
            else if (d.payment_status==='awaiting_verification' && currentPaymentStatus==='unpaid') { location.reload(); }
            else if ((d.expired || d.status==='cancelled') && d.payment_status!=='awaiting_verification') { handleExpired(); }
            else if (d.status === 'ready' && currentStatus !== 'ready') {
                playReadySound();
                showReadyNotification();
                showReadyOverlay();
                currentStatus = d.status;
            }
            else if (d.status !== currentStatus) { location.reload(); }
        }).catch(function(){}).finally(function(){ isPolling = false; });
    }
})();
</script>

{{-- QR Code Generation --}}
@if($isActive && $isUnpaid && $order->payment_method === 'qris' && !$isAwaitingVerification)
<script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>
<script>
(function() {
    var qrCanvas = null;

    async function generateQR() {
        var container = document.getElementById('qrContainer');
        if (!container) return;

        try {
            var resp = await fetch('/order/{{ $order->id }}/generate-qr');
            var data = await resp.json();
            if (data.error) throw new Error(data.error);

            qrCanvas = document.createElement('canvas');
            await QRCode.toCanvas(qrCanvas, data.qr, {
                width: 400,
                margin: 2,
                color: { dark: '#1c1917', light: '#ffffff' },
                errorCorrectionLevel: 'M',
                mode: 'byte'
            });

            var displayCanvas = document.createElement('canvas');
            displayCanvas.width = qrCanvas.width;
            displayCanvas.height = qrCanvas.height;
            displayCanvas.getContext('2d').drawImage(qrCanvas, 0, 0);
            displayCanvas.style.width = '200px';
            displayCanvas.style.height = '200px';

            container.innerHTML = '';
            container.appendChild(displayCanvas);

            var dlBtn = document.getElementById('downloadQRBtn');
            if (dlBtn) dlBtn.classList.remove('hidden');
        } catch (e) {
            container.innerHTML = [
                '<p class="text-red-600 text-xs">Gagal: ' + e.message + '</p>',
                '<button onclick="generateQR()" class="rounded-full border border-stone-200 text-stone-700 px-4 py-2 text-xs font-medium hover:bg-stone-50 transition mt-3">Coba lagi</button>'
            ].join('');
        }
    }

    window.generateQR = generateQR;

    window.downloadQR = function() {
        if (!qrCanvas) return;
        var c = document.createElement('canvas');
        var ctx = c.getContext('2d');
        var qs = 400;
        var pad = 40;
        var lh = 80;
        c.width = qs + pad * 2;
        c.height = qs + pad * 2 + lh;
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, c.width, c.height);
        ctx.drawImage(qrCanvas, pad, pad);
        ctx.fillStyle = '#1c1917';
        ctx.font = 'bold 28px Inter, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('Rp{{ number_format($order->total + $order->unique_code, 0, ',', '.') }}', c.width / 2, qs + pad + 40);
        ctx.font = '18px Inter, sans-serif';
        ctx.fillStyle = '#78716c';
        ctx.fillText('{{ $order->order_number }}', c.width / 2, qs + pad + 70);
        var link = document.createElement('a');
        link.download = 'QRIS-{{ $order->order_number }}.png';
        link.href = c.toDataURL('image/png');
        link.click();
    };

    generateQR();
})();
</script>
@endif

{{-- Cancelled countdown --}}
@if($order->status === 'cancelled' && !$isPaid)
<script>
(function() {
    var s = 10;
    var el = document.getElementById('countdown');
    if (!el) return;
    setInterval(function() {
        s--;
        if (el) el.textContent = s;
        if (s <= 0) window.location.href = '{{ $order->menu_url }}';
    }, 1000);
})();
</script>
@endif


{{-- History localStorage --}}
<script>
(function() {
    var historyData = {
        id: {{ $order->id }},
        number: '{{ $order->order_number }}',
        table: '{{ $order->table_code }}',
        status: '{{ $order->status }}',
        payment: '{{ $order->payment_status }}',
        total: {{ $order->total + $order->unique_code }}
    };
    var key = 'order_history_{{ $order->table_code }}';
    var history = [];
    try { history = JSON.parse(localStorage.getItem(key)) || []; } catch(e) {}
    var existingIndex = history.findIndex(function(x) { return x.id === historyData.id; });
    if (existingIndex >= 0) { history[existingIndex] = historyData; }
    else { history.unshift(historyData); }
    if (history.length > 20) history = history.slice(0, 20);
    localStorage.setItem(key, JSON.stringify(history));
})();
</script>
@endpush


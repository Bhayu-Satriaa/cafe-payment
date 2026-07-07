@extends('layouts.app')

@section('title', 'Cek Pesanan')

@push('styles')
<style>
.history-glow      { background: radial-gradient(circle at center, rgba(var(--app-r),var(--app-g),var(--app-b),0.28) 0%, transparent 70%); }
.history-glow-warm { background: radial-gradient(circle at center, rgba(120,53,15,0.16) 0%, transparent 70%); }
.search-box { background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.1); }
.search-box:focus-within { background: rgba(255,255,255,0.12); border-color: rgba(255,255,255,0.2); }
</style>
@endpush

@section('content')
<main class="min-h-screen bg-stone-50">

    {{-- ── Dark Hero with Search ── --}}
    <section class="relative bg-stone-900 overflow-hidden">

        {{-- Film grain --}}
        <div class="absolute inset-0 pointer-events-none opacity-[0.04]"
             style="background-image:url('data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22200%22%3E%3Cfilter id=%22g%22%3E%3CfeTurbulence type=%22fractalNoise%22 baseFrequency=%220.78%22 numOctaves=%224%22 stitchTiles=%22stitch%22/%3E%3CfeColorMatrix type=%22saturate%22 values=%220%22/%3E%3C/filter%3E%3Crect width=%22200%22 height=%22200%22 filter=%22url(%23g)%22/%3E%3C/svg%3E');background-size:200px 200px"></div>

        {{-- Dot grid --}}
        <div class="absolute inset-0 pointer-events-none" style="background-image:radial-gradient(rgba(255,255,255,0.02) 1px,transparent 1px);background-size:28px 28px"></div>

        {{-- Glows --}}
        <div class="history-glow      absolute -top-20 right-0    w-[500px] h-[500px] rounded-full blur-[120px] pointer-events-none"></div>
        <div class="history-glow-warm absolute bottom-0  -left-16 w-[380px] h-[380px] rounded-full blur-[100px] pointer-events-none"></div>

        {{-- Nav --}}
        <header class="relative z-10 max-w-lg mx-auto px-5 py-5 flex items-center justify-between">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                @if($siteLogoUrl)
                <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="w-8 h-8 rounded-full object-cover border border-white/20">
                @else
                <span class="w-8 h-8 rounded-full app-theme-bg flex items-center justify-center text-white text-sm font-semibold shrink-0">{{ $siteInitial }}</span>
                @endif
                <span class="font-semibold text-white/80 text-sm tracking-tight">{{ $siteName }}</span>
            </a>
        </header>

        {{-- Search --}}
        <div class="relative z-10 max-w-lg mx-auto px-5 pt-6 sm:pt-10 pb-0">
            <p class="text-[11px] uppercase tracking-[0.22em] text-stone-500 font-semibold mb-3 text-center">Lacak Pesanan</p>
            <h1 class="text-3xl sm:text-4xl font-semibold text-white text-center tracking-tight mb-8">Cek Pesananmu</h1>

            <div class="search-box border rounded-lg p-1.5 backdrop-blur-sm flex gap-2 transition-all">
                <input type="tel" id="phoneInput" maxlength="15" placeholder="08xxxxxxxxxx" autocomplete="tel"
                    class="flex-1 min-w-0 bg-transparent text-white placeholder-white/25 px-4 py-3 text-sm outline-none">
                <button onclick="fetchHistory()" id="btnCek"
                    class="app-theme-btn rounded-lg px-5 py-3 text-sm font-semibold shrink-0 transition">
                    Cek
                </button>
            </div>
            <p id="phoneError" class="text-xs text-red-400 mt-2.5 hidden text-center">Format tidak valid, contoh: 08123456789</p>
        </div>

        {{-- Wave --}}
        <div class="relative z-10 h-14 mt-12 sm:mt-16">
            <svg viewBox="0 0 1440 56" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none" class="absolute bottom-0 w-full h-full">
                <path d="M0,56 L0,36 C360,12 720,50 1080,28 C1260,16 1380,44 1440,36 L1440,56 Z" fill="#fafaf9"/>
            </svg>
        </div>
    </section>

    {{-- ── Results ── --}}
    <div class="max-w-lg mx-auto px-4 pt-3 pb-16">

        <div id="resultSection" class="hidden space-y-3">

            {{-- Skeleton loading --}}
            <div id="loadingState" class="hidden space-y-2">
                @for($i = 0; $i < 3; $i++)
                <div class="bg-white border border-stone-200/70 rounded-lg px-4 py-4 animate-pulse {{ $i > 0 ? 'opacity-'.($i === 1 ? '60' : '30') : '' }}">
                    <div class="flex justify-between items-center mb-3">
                        <div class="h-3.5 bg-stone-100 rounded-full w-36"></div>
                        <div class="h-5 bg-stone-100 rounded-full w-20"></div>
                    </div>
                    <div class="flex justify-between items-center">
                        <div class="h-3 bg-stone-100 rounded-full w-24"></div>
                        <div class="h-3.5 bg-stone-100 rounded-full w-20"></div>
                    </div>
                </div>
                @endfor
            </div>

            {{-- Empty state --}}
            <div id="emptyState" class="hidden bg-white border border-stone-200/70 rounded-lg p-12 text-center">
                <div class="text-5xl mb-4">☕</div>
                <p class="font-semibold text-stone-800 text-base">Belum ada pesanan</p>
                <p class="text-sm text-stone-400 mt-2 leading-relaxed">Tidak ada pesanan dalam 7 hari terakhir<br>untuk nomor ini.</p>
                <a href="{{ route('menu.takeaway') }}" class="inline-block mt-5 text-sm font-medium app-theme-text hover:opacity-75 transition">
                    Yuk, pesan sekarang →
                </a>
            </div>

            {{-- Result label --}}
            <p id="resultLabel" class="hidden text-[11px] text-stone-400 font-medium uppercase tracking-wider px-1">7 hari terakhir</p>

            {{-- Order list --}}
            <div id="orderList" class="hidden space-y-2"></div>

        </div>

    </div>
</main>

<script>
(function() {
    var PHONE_RE = /^(\+62|62|0)8[0-9]{7,12}$/;
    var phoneInput    = document.getElementById('phoneInput');
    var phoneError    = document.getElementById('phoneError');
    var resultSection = document.getElementById('resultSection');
    var loadingState  = document.getElementById('loadingState');
    var emptyState    = document.getElementById('emptyState');
    var orderList     = document.getElementById('orderList');
    var resultLabel   = document.getElementById('resultLabel');

    phoneInput.addEventListener('keydown', function(e) { if (e.key === 'Enter') fetchHistory(); });

    function esc(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function statusBadge(o) {
        if (o.status === 'cancelled')              return '<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-red-50 text-red-600">Dibatalkan</span>';
        if (o.status === 'completed')              return '<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700">Selesai</span>';
        if (o.status === 'ready')                  return '<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700">Siap diambil</span>';
        if (o.status === 'preparing')              return '<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-stone-100 text-stone-600">Disiapkan</span>';
        if (o.payment === 'awaiting_verification') return '<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700">Menunggu verifikasi</span>';
        if (o.payment === 'paid')                  return '<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700">Dibayar</span>';
        return '<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-stone-100 text-stone-500">Menunggu</span>';
    }

    function statusDot(o) {
        if (o.status === 'cancelled') return 'background:#ef4444';
        if (o.status === 'completed' || o.status === 'ready') return 'background:#10b981';
        if (o.status === 'preparing') return 'background:#6b7280';
        if (o.payment === 'awaiting_verification') return 'background:#f59e0b';
        return 'background:#d1d5db';
    }

    window.fetchHistory = function() {
        var phone = phoneInput.value.trim();
        phoneError.classList.add('hidden');
        if (!PHONE_RE.test(phone)) { phoneError.classList.remove('hidden'); return; }

        localStorage.setItem('customer_phone', phone);

        resultSection.classList.remove('hidden');
        loadingState.classList.remove('hidden');
        emptyState.classList.add('hidden');
        orderList.classList.add('hidden');
        resultLabel.classList.add('hidden');

        fetch('/api/orders/by-phone?phone=' + encodeURIComponent(phone))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                loadingState.classList.add('hidden');
                if (!data || !data.length) { emptyState.classList.remove('hidden'); return; }

                var html = '';
                for (var i = 0; i < data.length; i++) {
                    var o = data[i];
                    html += '<a href="/order/' + esc(o.number) + '" class="block bg-white border border-stone-200/70 rounded-lg px-4 py-4 hover:border-stone-300 hover:shadow-sm transition-all active:scale-[0.99] group">';
                    html += '<div class="flex items-center justify-between gap-3 mb-2.5">';
                    html += '<div class="flex items-center gap-2.5 min-w-0">';
                    html += '<span class="w-2 h-2 rounded-full shrink-0" style="' + statusDot(o) + '"></span>';
                    html += '<span class="font-semibold text-stone-900 text-sm truncate">' + esc(o.number) + '</span>';
                    html += '</div>';
                    html += statusBadge(o);
                    html += '</div>';
                    html += '<div class="flex items-center justify-between pl-[18px]">';
                    html += '<span class="text-xs text-stone-400">' + esc(o.date) + '</span>';
                    html += '<span class="font-semibold text-stone-900 text-sm tabular-nums">Rp' + (o.total || 0).toLocaleString('id-ID') + '</span>';
                    html += '</div>';
                    html += '</a>';
                }

                orderList.innerHTML = html;
                orderList.classList.remove('hidden');
                resultLabel.classList.remove('hidden');
            })
            .catch(function() {
                loadingState.classList.add('hidden');
                emptyState.classList.remove('hidden');
            });
    };

    var saved = localStorage.getItem('customer_phone') || '';
    if (saved && PHONE_RE.test(saved)) { phoneInput.value = saved; fetchHistory(); }
})();
</script>
@endsection

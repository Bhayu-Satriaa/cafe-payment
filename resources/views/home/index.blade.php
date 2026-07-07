@extends('layouts.app')

@section('title', $siteName)

@php
$accentColor = $siteOwner?->theme_color ?? '#b45309';
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) $accentColor = '#b45309';
$tagline     = $siteOwner?->landing_tagline    ?: 'Coffee · Food · Vibes';
$heading     = $siteOwner?->landing_heading    ?: 'Tempat nongkrong favorit.';
$description = $siteOwner?->landing_description ?: 'Pesan kopi dan makanan favoritmu, bayar cashless, tinggal duduk santai.';
$subline     = $siteOwner?->landing_subline    ?: 'dari biji, sampai cangkir.';
$quote       = $siteOwner?->landing_quote      ?: 'Setiap tegukan dimulai dari sini.';
@endphp

@push('styles')
<style>
/* ── Glows ── */
.hero-glow      { background: radial-gradient(circle at center, rgba(var(--app-r),var(--app-g),var(--app-b),0.35) 0%, transparent 70%); }
.hero-glow-sm   { background: radial-gradient(circle at center, rgba(var(--app-r),var(--app-g),var(--app-b),0.15) 0%, transparent 70%); }
/* Always-warm amber - coffee warmth regardless of theme */
.hero-glow-warm { background: radial-gradient(circle at center, rgba(180,83,9,0.22) 0%, transparent 70%); }

.tagline-pill {
    color: rgba(var(--app-r),var(--app-g),var(--app-b),1);
    border-color: rgba(var(--app-r),var(--app-g),var(--app-b),0.3);
    background: rgba(var(--app-r),var(--app-g),var(--app-b),0.08);
}

/* ── Steam ── */
.steam-wrap { animation: steam-rise 3.8s ease-in-out infinite; transform-origin: bottom center; }
.steam-wrap:nth-child(2) { animation-delay: 1.3s; animation-duration: 4.5s; }
.steam-wrap:nth-child(3) { animation-delay: 2.6s; animation-duration: 3.2s; }
@keyframes steam-rise {
    0%   { opacity: 0; transform: translateY(0)    scaleX(1); }
    20%  { opacity: 0.55; }
    80%  { opacity: 0.2; }
    100% { opacity: 0; transform: translateY(-60px) scaleX(1.7); }
}

/* ── Floating beans ── */
.bean-a { animation: bean-drift  9s  ease-in-out infinite; }
.bean-b { animation: bean-drift  12s ease-in-out infinite 3.5s reverse; }
.bean-c { animation: bean-drift  7s  ease-in-out infinite 1.8s; }
.bean-d { animation: bean-drift  14s ease-in-out infinite 5s   reverse; }
@keyframes bean-drift {
    0%,100% { transform: translateY(0)     rotate(0deg); }
    50%     { transform: translateY(-14px) rotate(10deg); }
}

/* ── Vignette ── */
.hero-vignette {
    background: radial-gradient(ellipse at center, transparent 40%, rgba(12,10,9,0.6) 100%);
}
</style>
@endpush

@section('content')
<main>

{{-- ═══════════════════════════════════════ --}}
{{--  HERO                                   --}}
{{-- ═══════════════════════════════════════ --}}
<section class="relative bg-stone-900 min-h-screen flex flex-col overflow-hidden">

    {{-- Dot grid --}}
    <div class="absolute inset-0 pointer-events-none" style="background-image:radial-gradient(rgba(255,255,255,0.022) 1px,transparent 1px);background-size:28px 28px"></div>

    {{-- Film grain texture - analog warmth --}}
    <div class="absolute inset-0 pointer-events-none opacity-[0.045]"
         style="background-image:url('data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22200%22%3E%3Cfilter id=%22g%22%3E%3CfeTurbulence type=%22fractalNoise%22 baseFrequency=%220.78%22 numOctaves=%224%22 stitchTiles=%22stitch%22/%3E%3CfeColorMatrix type=%22saturate%22 values=%220%22/%3E%3C/filter%3E%3Crect width=%22200%22 height=%22200%22 filter=%22url(%23g)%22/%3E%3C/svg%3E');background-size:200px 200px"></div>

    {{-- Vignette --}}
    <div class="hero-vignette absolute inset-0 pointer-events-none"></div>

    {{-- Theme glow (top-right) --}}
    <div class="hero-glow    absolute -top-32 right-[-5%]  w-[650px] h-[650px] rounded-full blur-[130px] pointer-events-none"></div>
    <div class="hero-glow-sm absolute bottom-0  -left-24   w-[400px] h-[400px] rounded-full blur-[100px] pointer-events-none"></div>
    {{-- Warm amber glow - always there for coffee vibe --}}
    <div class="hero-glow-warm absolute bottom-20 right-1/4 w-[400px] h-[400px] rounded-full blur-[130px] pointer-events-none"></div>

    {{-- ═══ Coffee Cup Illustration (desktop only) ═══ --}}
    <div class="absolute right-[3%] xl:right-[8%] 2xl:right-[12%] top-1/2 -translate-y-[54%] pointer-events-none hidden lg:flex flex-col items-center select-none">

        {{-- Steam wisps --}}
        <div class="flex gap-7 justify-center items-end h-16 mb-0.5 overflow-visible">
            <div class="steam-wrap">
                <svg width="10" height="48" viewBox="0 0 10 48" fill="none">
                    <path d="M5 48 Q9 36 5 24 Q1 12 5 0" stroke="rgba(255,255,255,0.22)" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="steam-wrap">
                <svg width="10" height="58" viewBox="0 0 10 58" fill="none">
                    <path d="M5 58 Q1 43 5 29 Q9 15 5 0" stroke="rgba(255,255,255,0.16)" stroke-width="2.5" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="steam-wrap">
                <svg width="10" height="44" viewBox="0 0 10 44" fill="none">
                    <path d="M5 44 Q9 33 5 22 Q1 11 5 0" stroke="rgba(255,255,255,0.2)" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
        </div>

        {{-- Cup SVG --}}
        <svg width="250" height="248" viewBox="0 0 250 248" fill="none" xmlns="http://www.w3.org/2000/svg">
            {{-- Cup body --}}
            <path d="M50 72 L200 72 L184 190 Q177 208 150 208 L100 208 Q73 208 66 190 Z"
                  fill="rgba(255,255,255,0.025)" stroke="rgba(255,255,255,0.11)" stroke-width="1.5" stroke-linejoin="round"/>
            {{-- Handle --}}
            <path d="M200 94 Q234 94 234 126 Q234 158 200 158"
                  stroke="rgba(255,255,255,0.09)" stroke-width="2.5" fill="none" stroke-linecap="round"/>
            {{-- Coffee surface --}}
            <ellipse cx="125" cy="76" rx="72" ry="11"
                     fill="rgba(120,63,8,0.28)" stroke="rgba(255,255,255,0.07)" stroke-width="1"/>
            {{-- Latte art - heart --}}
            <path d="M103 73 Q103 65 111 65 Q119 65 125 74 Q131 65 139 65 Q147 65 147 73 Q147 84 125 95 Q103 84 103 73 Z"
                  fill="rgba(255,255,255,0.045)" stroke="rgba(255,255,255,0.07)" stroke-width="0.75"/>
            {{-- Saucer --}}
            <ellipse cx="125" cy="216" rx="104" ry="15"
                     fill="rgba(255,255,255,0.018)" stroke="rgba(255,255,255,0.07)" stroke-width="1.5"/>
            <ellipse cx="125" cy="216" rx="72" ry="8"
                     fill="none" stroke="rgba(255,255,255,0.04)" stroke-width="1"/>
        </svg>
    </div>

    {{-- ═══ Floating coffee beans ═══ --}}
    <div class="absolute inset-0 pointer-events-none overflow-hidden select-none" aria-hidden="true">
        <div class="bean-a absolute top-[17%] left-[7%] opacity-[0.28]">
            <svg width="22" height="32" viewBox="0 0 20 30"><ellipse cx="10" cy="15" rx="8" ry="13" fill="#92400e"/><path d="M10 2 Q6 15 10 28" stroke="#b45309" stroke-width="1.5" fill="none"/></svg>
        </div>
        <div class="bean-b absolute top-[54%] left-[4%] opacity-[0.14]">
            <svg width="15" height="22" viewBox="0 0 20 30"><ellipse cx="10" cy="15" rx="8" ry="13" fill="rgba(255,255,255,0.6)"/><path d="M10 2 Q6 15 10 28" stroke="rgba(255,255,255,0.8)" stroke-width="1.5" fill="none"/></svg>
        </div>
        <div class="bean-c absolute top-[30%] left-[17%] opacity-[0.2]">
            <svg width="12" height="17" viewBox="0 0 20 30"><ellipse cx="10" cy="15" rx="8" ry="13" fill="#92400e"/><path d="M10 2 Q6 15 10 28" stroke="#b45309" stroke-width="1.5" fill="none"/></svg>
        </div>
        <div class="bean-d absolute bottom-[28%] left-[10%] opacity-[0.15]">
            <svg width="18" height="26" viewBox="0 0 20 30"><ellipse cx="10" cy="15" rx="8" ry="13" fill="rgba(255,255,255,0.5)"/><path d="M10 2 Q6 15 10 28" stroke="rgba(255,255,255,0.7)" stroke-width="1.5" fill="none"/></svg>
        </div>
        {{-- A few on the right side too, behind the cup --}}
        <div class="bean-b absolute top-[20%] right-[2%] opacity-[0.08]">
            <svg width="28" height="40" viewBox="0 0 20 30"><ellipse cx="10" cy="15" rx="8" ry="13" fill="rgba(255,255,255,0.5)"/><path d="M10 2 Q6 15 10 28" stroke="rgba(255,255,255,0.7)" stroke-width="1.5" fill="none"/></svg>
        </div>
        <div class="bean-a absolute bottom-[20%] right-[1%] opacity-[0.06]">
            <svg width="20" height="28" viewBox="0 0 20 30"><ellipse cx="10" cy="15" rx="8" ry="13" fill="#92400e"/><path d="M10 2 Q6 15 10 28" stroke="#b45309" stroke-width="1.5" fill="none"/></svg>
        </div>
    </div>

    {{-- ── Nav ── --}}
    <header class="relative z-10 px-6 sm:px-10 lg:px-16 py-7 flex items-center justify-between">
        <div class="flex items-center gap-3">
            @if($siteLogoUrl)
            <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="w-9 h-9 rounded-full object-cover border border-white/20">
            @else
            <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-sm font-bold border border-white/10" style="background:rgba(var(--app-r),var(--app-g),var(--app-b),0.75)">{{ $siteInitial }}</div>
            @endif
            <span class="text-white font-semibold tracking-tight text-sm">{{ $siteName }}</span>
        </div>
        <a href="{{ route('order.history') }}" class="text-stone-400 hover:text-stone-200 text-sm transition-colors">Cek Pesanan</a>
    </header>

    {{-- ── Hero Content ── --}}
    {{-- Mobile/tablet: centered; Desktop (lg+): left-aligned with cup on right --}}
    <div class="relative z-10 flex-1 flex items-center justify-center lg:justify-start px-6 sm:px-10 lg:px-16 pb-10 pt-8 lg:pt-0">
        <div class="max-w-xl lg:max-w-[520px] xl:max-w-[600px] w-full text-center lg:text-left">

            {{-- Tagline pill --}}
            <div class="tagline-pill inline-flex items-center gap-2 rounded-lg px-4 py-1.5 border text-[11px] font-semibold tracking-widest uppercase mb-8">
                <span class="w-1.5 h-1.5 rounded-full app-theme-bg"></span>
                {{ $tagline }}
            </div>

            {{-- Heading --}}
            <h1 class="text-4xl sm:text-6xl lg:text-6xl xl:text-7xl font-semibold text-white leading-[0.93] tracking-tight">
                {{ $heading }}
            </h1>

            {{-- Atmospheric sub-line --}}
            <p class="mt-4 text-stone-600 text-sm font-mono tracking-widest">{{ $subline }}</p>

            {{-- Description --}}
            <p class="mt-6 text-base sm:text-lg text-stone-400 max-w-md leading-relaxed mx-auto lg:mx-0">
                {{ $description }}
            </p>

            {{-- CTA Buttons --}}
            <div class="mt-10 flex flex-col sm:flex-row gap-3 justify-center lg:justify-start">
                <a href="{{ route('menu.takeaway') }}" class="app-theme-btn inline-flex items-center justify-center gap-2 rounded-lg px-7 py-3.5 text-sm font-semibold transition min-h-[48px]">
                    Lihat Menu
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </a>
                <a href="{{ route('order.history') }}" class="inline-flex items-center justify-center rounded-lg border border-white/10 text-stone-400 hover:text-stone-200 hover:border-white/20 px-7 py-3.5 text-sm transition min-h-[48px]">
                    Cek Pesanan
                </a>
            </div>

            {{-- Feature line --}}
            <div class="mt-12 flex flex-wrap items-center justify-center lg:justify-start gap-x-7 gap-y-2.5">
                @foreach(['Kopi & makanan segar', 'Bayar via QRIS', 'Langsung ke mejamu'] as $f)
                <span class="text-stone-600 text-xs tracking-wide">{{ $f }}</span>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Clean divider --}}
    <div class="relative z-10 h-16 -mb-1 shrink-0 bg-gradient-to-b from-transparent to-stone-50"></div>
</section>

{{-- ═══════════════════════════════════════ --}}
{{--  CARA PESAN                             --}}
{{-- ═══════════════════════════════════════ --}}
<section class="bg-stone-50 px-6 sm:px-10 lg:px-16 pt-16 pb-20 sm:pb-28">
    <div class="max-w-5xl mx-auto">

        {{-- Atmosphere quote --}}
        <p class="text-center text-stone-400 font-light mb-12 leading-relaxed">
            "{{ $quote }}"
        </p>

        <div class="flex items-center gap-4 mb-14">
            <div class="h-px flex-1 bg-stone-200"></div>
            <p class="text-[11px] uppercase tracking-[0.25em] text-stone-400 font-semibold whitespace-nowrap">Cara Pesan</p>
            <div class="h-px flex-1 bg-stone-200"></div>
        </div>

        {{-- Zig-zag layout --}}
        <div class="space-y-12 lg:space-y-0">
            @foreach([
                ['Pilih Menu',    'Buka daftar menu, pilih kopi atau makanan favoritmu. Tersedia berbagai pilihan minuman dan hidangan.'],
                ['Pesan & Bayar', 'Konfirmasi pesanan dan selesaikan pembayaran cashless via QRIS atau tunai di kasir.'],
                ['Nikmati',       'Duduk santai, pesananmu segera kami racik dan siap tersaji.'],
            ] as $i => [$title, $desc])
            <div class="lg:grid lg:grid-cols-2 lg:gap-16 lg:items-center {{ $i % 2 === 1 ? 'lg:direction-rtl' : '' }}">
                <div class="{{ $i % 2 === 1 ? 'lg:order-2 lg:text-right' : '' }}">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-stone-900 text-white text-sm font-semibold mb-4">{{ $i + 1 }}</span>
                    <h3 class="text-lg font-semibold text-stone-900 mb-2">{{ $title }}</h3>
                    <p class="text-stone-500 text-sm leading-relaxed max-w-md {{ $i % 2 === 1 ? 'lg:ml-auto' : '' }}">{{ $desc }}</p>
                </div>
                <div class="hidden lg:block {{ $i % 2 === 1 ? 'lg:order-1' : '' }}">
                    <div class="h-32 rounded-2xl bg-gradient-to-br from-stone-100 to-stone-200/50 border border-stone-200/50"></div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════ --}}
{{--  FOOTER                                 --}}
{{-- ═══════════════════════════════════════ --}}
<footer class="bg-stone-900 px-6 sm:px-10 lg:px-16 py-10">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-2.5">
            @if($siteLogoUrl)
            <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="w-7 h-7 rounded-full object-cover opacity-50">
            @else
            <div class="w-7 h-7 rounded-full flex items-center justify-center text-white text-xs font-bold opacity-50" style="background:rgba(var(--app-r),var(--app-g),var(--app-b),0.8)">{{ $siteInitial }}</div>
            @endif
            <span class="text-stone-500 text-sm font-medium">{{ $siteName }}</span>
        </div>
        <div class="flex items-center gap-6">
            <a href="{{ route('order.history') }}" class="text-stone-600 hover:text-stone-400 text-xs transition-colors">Cek Pesanan</a>
            <a href="{{ route('menu.takeaway') }}" class="text-stone-600 hover:text-stone-400 text-xs transition-colors">Menu</a>
            <p class="text-stone-700 text-xs">&copy; {{ date('Y') }} {{ $siteName }}</p>
        </div>
    </div>
</footer>

</main>
@endsection

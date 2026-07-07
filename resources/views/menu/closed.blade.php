@extends('layouts.app')
@section('title', ($owner->restaurant_name ?? 'Cafe') . ' - Sedang Tutup')

@push('styles')
<style>
.closed-glow      { background: radial-gradient(circle at center, rgba(var(--app-r),var(--app-g),var(--app-b),0.2) 0%, transparent 70%); }
.closed-glow-warm { background: radial-gradient(circle at center, rgba(120,53,15,0.18) 0%, transparent 70%); }
@keyframes moon-float {
    0%,100% { transform: translateY(0) rotate(-3deg); }
    50%     { transform: translateY(-10px) rotate(3deg); }
}
.moon-float { animation: moon-float 5s ease-in-out infinite; display: inline-block; }
</style>
@endpush

@section('content')
@php
$cafeName    = $owner->restaurant_name ?? 'Cafe';
$cafeInitial = strtoupper(substr($cafeName, 0, 1));
$cafeLogoUrl = $owner && $owner->cafe_logo ? Storage::url($owner->cafe_logo) : null;
$tz          = $owner->timezone ?? 'Asia/Jakarta';
$open        = $owner->open_time  ?? '';
$close       = $owner->close_time ?? '';
@endphp

<main class="min-h-screen bg-stone-900 flex flex-col overflow-hidden relative">

    {{-- Film grain --}}
    <div class="absolute inset-0 pointer-events-none opacity-[0.04]"
         style="background-image:url('data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22200%22%3E%3Cfilter id=%22g%22%3E%3CfeTurbulence type=%22fractalNoise%22 baseFrequency=%220.78%22 numOctaves=%224%22 stitchTiles=%22stitch%22/%3E%3CfeColorMatrix type=%22saturate%22 values=%220%22/%3E%3C/filter%3E%3Crect width=%22200%22 height=%22200%22 filter=%22url(%23g)%22/%3E%3C/svg%3E');background-size:200px 200px"></div>

    {{-- Dot grid --}}
    <div class="absolute inset-0 pointer-events-none" style="background-image:radial-gradient(rgba(255,255,255,0.018) 1px,transparent 1px);background-size:28px 28px"></div>

    {{-- Theme glow --}}
    <div class="closed-glow absolute -top-20 right-0 w-[500px] h-[500px] rounded-full blur-[120px] pointer-events-none"></div>
    {{-- Warm amber --}}
    <div class="closed-glow-warm absolute bottom-0 -left-20 w-[420px] h-[420px] rounded-full blur-[110px] pointer-events-none"></div>

    {{-- Header --}}
    <header class="relative z-10 px-6 sm:px-10 py-6">
        <a href="{{ url('/') }}" class="flex items-center gap-3 hover:opacity-80 transition">
            @if($cafeLogoUrl)
            <img src="{{ $cafeLogoUrl }}" alt="{{ $cafeName }}" class="w-9 h-9 rounded-full object-cover border border-white/20">
            @else
            <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-sm font-bold border border-white/10 app-theme-bg">{{ $cafeInitial }}</div>
            @endif
            <span class="font-semibold text-white/80 tracking-tight text-sm">{{ $cafeName }}</span>
        </a>
    </header>

    {{-- Center content --}}
    <div class="relative z-10 flex-1 flex flex-col items-center justify-center px-5 sm:px-10 pb-16 pt-4 text-center max-w-lg mx-auto w-full">

        <div class="moon-float text-5xl mb-8 select-none">🌙</div>

        <p class="text-[11px] uppercase tracking-[0.25em] text-stone-500 font-semibold mb-4">Sedang Tutup</p>

        <h1 class="text-3xl sm:text-4xl font-semibold text-white tracking-tight leading-tight">
            Kami belum buka.
        </h1>
        <p class="mt-3 text-stone-600 font-mono text-sm tracking-wider">kembali lagi saat jam buka ya.</p>

        @if($open && $close)
        <div class="mt-8 inline-flex flex-wrap items-center justify-center gap-3 bg-white/5 border border-white/10 rounded-lg px-6 py-4 text-sm">
            <span class="text-stone-500">Jam operasional</span>
            <span class="text-white font-semibold tabular-nums">{{ $open }} - {{ $close }}</span>
            <span class="text-stone-600 text-xs">({{ \Carbon\Carbon::now()->setTimezone($tz)->format('T') }})</span>
        </div>
        @endif

        <div class="mt-10 flex flex-wrap justify-center gap-5 text-xs text-stone-700">
            @foreach(['Kopi segar', 'Makanan lezat', 'Suasana nyaman'] as $f)
            <span>{{ $f }}</span>
            @endforeach
        </div>

        <a href="{{ url('/') }}" class="mt-12 inline-flex items-center gap-2 text-stone-600 hover:text-stone-300 text-sm transition-colors">
            ← Kembali ke beranda
        </a>
    </div>
</main>
@endsection

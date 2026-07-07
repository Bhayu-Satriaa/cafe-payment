@extends('layouts.app')

@section('title', 'Verifikasi Pesanan')

@push('styles')
<style>
.verify-glow {
    background: radial-gradient(circle at center, rgba(var(--app-r),var(--app-g),var(--app-b),0.12) 0%, transparent 70%);
}
</style>
@endpush

@section('content')
<main class="min-h-screen bg-stone-50 flex flex-col">

    {{-- Header --}}
    <header class="bg-white border-b border-stone-200 sticky top-0 z-10">
        <div class="max-w-lg mx-auto px-5 py-4 flex items-center justify-between">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                @if($siteLogoUrl)
                <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="w-8 h-8 rounded-full object-cover border border-stone-200">
                @else
                <span class="w-8 h-8 rounded-full app-theme-bg flex items-center justify-center text-white text-sm font-semibold shrink-0">{{ $siteInitial }}</span>
                @endif
                <span class="font-semibold text-stone-900 text-sm tracking-tight">{{ $siteName }}</span>
            </a>
            <span class="text-xs text-stone-400 font-mono">{{ $order->order_number }}</span>
        </div>
    </header>

    {{-- Content --}}
    <div class="flex-1 flex items-center justify-center px-5 py-12 sm:py-20">
        <div class="w-full max-w-sm sm:max-w-md">

            {{-- Icon --}}
            <div class="relative flex justify-center mb-8">
                <div class="verify-glow absolute inset-0 rounded-full blur-2xl"></div>
                <div class="relative w-16 h-16 rounded-2xl flex items-center justify-center text-2xl border border-stone-100 bg-white shadow-sm" style="box-shadow: 0 0 0 6px rgba(var(--app-r),var(--app-g),var(--app-b),0.08)">
                    🔒
                </div>
            </div>

            {{-- Title --}}
            <div class="text-center mb-7">
                <h1 class="text-xl font-semibold text-stone-900">Verifikasi Pesanan</h1>
                <p class="text-sm text-stone-500 mt-2 leading-relaxed">
                    Masukkan nomor HP yang kamu gunakan saat memesan untuk melihat status pesanan.
                </p>
            </div>

            {{-- Error --}}
            @if($errors->has('phone'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 mb-5">
                {{ $errors->first('phone') }}
            </div>
            @endif

            {{-- Form --}}
            <form id="verifyForm" action="{{ route('order.verifyPhone', $order) }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="text-xs font-medium text-stone-500 uppercase tracking-wider block mb-2">Nomor HP</label>
                    <input type="tel" name="phone" id="phoneInput" required maxlength="15"
                        value="{{ old('phone') }}"
                        class="w-full border border-stone-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-stone-400 transition bg-white"
                        placeholder="08xxxxxxxxxx" autocomplete="tel">
                </div>
                <button type="submit" class="w-full rounded-full app-theme-btn py-3.5 text-sm font-semibold transition min-h-[48px]">
                    Lihat Pesanan
                </button>
            </form>

        </div>
    </div>
</main>

<script>
(function() {
    var PHONE_RE = /^(\+62|62|0)8[0-9]{7,12}$/;
    var savedPhone = localStorage.getItem('customer_phone') || '';
    if (savedPhone && PHONE_RE.test(savedPhone)) {
        var input = document.getElementById('phoneInput');
        if (input && !input.value) {
            input.value = savedPhone;
            document.getElementById('verifyForm').submit();
        }
    }
})();
</script>
@endsection

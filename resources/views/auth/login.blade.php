@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<main class="min-h-screen flex flex-col">

    {{-- Top bar --}}
    <header class="px-6 sm:px-10 py-6">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2">
            @if($siteLogoUrl)<img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="w-8 h-8 rounded-full object-cover border border-stone-200">@else<span class="w-8 h-8 rounded-full app-theme-bg flex items-center justify-center text-white text-sm font-semibold">{{ $siteInitial }}</span>@endif
            <span class="font-semibold tracking-tight text-stone-900">{{ $siteName }}</span>
        </a>
    </header>

    {{-- Form --}}
    <section class="flex-1 flex items-center px-6 sm:px-10 py-12">
        <div class="w-full max-w-sm mx-auto">
            <p class="text-xs uppercase tracking-[0.2em] app-theme-text font-medium">Staff</p>
            <h1 class="mt-4 text-4xl font-semibold tracking-tight text-stone-900">Masuk</h1>
            <p class="mt-2 text-stone-500">Gunakan akun staff kamu untuk lanjut.</p>

            <form method="POST" action="{{ route('login') }}" class="mt-10 space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        autofocus
                        placeholder="nama@cafe.com"
                        class="block w-full rounded-lg border border-stone-200/70 bg-white px-4 py-3 text-sm text-stone-900 placeholder:text-stone-400 focus:border-stone-900 focus:ring-0 focus:outline-none transition"
                    />
                    @error('email')
                        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Kata sandi</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="block w-full rounded-lg border border-stone-200/70 bg-white px-4 py-3 text-sm text-stone-900 placeholder:text-stone-400 focus:border-stone-900 focus:ring-0 focus:outline-none transition"
                    />
                    @error('password')
                        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg app-theme-btn px-6 py-3.5 text-sm font-semibold transition"
                >
                    Masuk
                </button>
            </form>

            <div class="mt-8 pt-8 border-t border-stone-200">
                <a href="{{ url('/') }}" class="text-sm text-stone-500 hover:text-stone-900 transition">
                    ← Kembali ke beranda
                </a>
            </div>
        </div>
    </section>
</main>
@endsection

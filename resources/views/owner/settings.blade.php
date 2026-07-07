@php $activeMenu = 'settings'; @endphp
@extends('layouts.admin')

@section('title', 'Pengaturan Cafe')
@section('header', 'Pengaturan Cafe')
@section('subtitle', 'Atur identitas, tampilan, jam operasional, dan notifikasi')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

    {{-- Cafe identity form --}}
    <div class="bg-white border border-stone-200 rounded-2xl p-6">
        <h3 class="text-base font-semibold text-stone-900 mb-5 flex items-center gap-2">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="text-stone-400"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><path d="M9 22V12h6v10"/></svg>
            Identitas &amp; Tampilan
        </h3>

        <form method="POST" action="{{ route('owner.settings.update') }}" enctype="multipart/form-data">
            @csrf

            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Nama Cafe</label>
                <input type="text" name="restaurant_name" value="{{ old('restaurant_name', $owner->restaurant_name) }}"
                    required placeholder="Cafe Santuy"
                    class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-400 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
            </div>

            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Alamat Cafe</label>
                <textarea name="cafe_address" maxlength="300" rows="2"
                    placeholder="Jl. Kopi No. 1, Bandung, Jawa Barat"
                    class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 placeholder-stone-300 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition text-sm resize-none">{{ old('cafe_address', $owner->cafe_address ?? '') }}</textarea>
                <p class="text-stone-400 text-xs mt-1.5">Ditampilkan di footer struk cetak.</p>
            </div>

            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Password WiFi <span class="normal-case text-stone-400 font-normal">(opsional)</span></label>
                <input type="text" name="cafe_wifi" maxlength="100"
                    value="{{ old('cafe_wifi', $owner->cafe_wifi ?? '') }}"
                    placeholder="NamaWifi | password123"
                    class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 placeholder-stone-300 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                <p class="text-stone-400 text-xs mt-1.5">Contoh: <span class="font-mono">CafeSantuy | kopi123</span> — ditampilkan di struk jika diisi.</p>
            </div>

            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Logo Cafe</label>
                @if($owner->cafe_logo)
                <div class="mb-3 flex items-center gap-3">
                    <img src="{{ Storage::url($owner->cafe_logo) }}" alt="Logo" class="w-16 h-16 rounded-xl object-cover border border-stone-200">
                    <span class="text-xs text-stone-500">Logo saat ini. Upload baru untuk mengganti.</span>
                </div>
                @endif
                <input type="file" name="cafe_logo" accept="image/jpeg,image/png,image/jpg"
                    class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-700 file:mr-3 file:py-1 file:px-3 file:rounded-full file:border-0 file:bg-stone-100 file:text-stone-700 file:text-xs file:font-medium hover:file:bg-stone-200 min-h-[44px]">
                <p class="text-stone-400 text-xs mt-1.5">Format: JPEG, PNG. Maks: 2MB.</p>
            </div>

            {{-- Theme color --}}
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="13.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="10.5" r="2.5"/><circle cx="8.5" cy="7.5" r="2.5"/><circle cx="6.5" cy="12.5" r="2.5"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 011.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>
                    Warna Tema
                </label>
                <div class="flex items-center gap-3">
                    <input type="color" name="theme_color" id="themeColorPicker"
                        value="{{ old('theme_color', $owner->theme_color ?? '#b45309') }}"
                        class="w-12 h-12 rounded-xl border border-stone-200 cursor-pointer p-1">
                    <div>
                        <div class="text-sm font-medium text-stone-900" id="themeColorHex">{{ old('theme_color', $owner->theme_color ?? '#b45309') }}</div>
                        <div class="text-xs text-stone-400 mt-0.5">Klik untuk pilih warna bebas</div>
                    </div>
                </div>
                <div class="flex gap-1.5 flex-wrap mt-3">
                    @foreach(['#b45309','#1d4ed8','#059669','#6d28d9','#be123c','#334155','#0f766e','#c2410c','#7c2d12','#1e3a5f'] as $preset)
                    <button type="button" onclick="document.getElementById('themeColorPicker').value='{{ $preset }}'; document.getElementById('themeColorHex').textContent='{{ $preset }}';"
                        class="w-7 h-7 rounded-lg border-2 border-white shadow-sm hover:scale-110 transition-transform"
                        style="background:{{ $preset }}" title="{{ $preset }}"></button>
                    @endforeach
                </div>
            </div>

            {{-- QR Design (global for all tables) --}}
            <div class="mb-4 border-t border-stone-100 pt-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="17" width="3" height="4"/><rect x="17" y="14" width="4" height="3"/></svg>
                    Desain QR Code Meja <span class="normal-case text-stone-400 font-normal">(berlaku untuk semua meja)</span>
                </label>
                <div class="space-y-3 mb-3">
                    <div>
                        <label class="text-xs text-stone-400 mb-1.5 block">Tema</label>
                        <div class="grid grid-cols-3 gap-1.5">
                            @foreach([['classic','Classic','Header gelap'],['minimal','Minimal','Putih bersih'],['color','Colorful','Warna tema']] as [$v,$l,$d])
                            @php $sel = old('qr_theme', $owner->qr_theme ?? 'classic') === $v; @endphp
                            <label class="cursor-pointer">
                                <input type="radio" name="qr_theme" value="{{ $v }}" {{ $sel ? 'checked' : '' }} class="sr-only">
                                <div class="p-2 rounded-xl border-2 text-center transition {{ $sel ? 'theme-sel' : 'border-stone-200 hover:border-stone-300' }}">
                                    <div class="text-[11px] font-semibold text-stone-900">{{ $l }}</div>
                                    <div class="text-[10px] text-stone-400">{{ $d }}</div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="text-xs text-stone-400 mb-1.5 block">Ukuran & Layout</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach([['compact','Kotak','300px'],['standard','Standar','380px'],['tall','Panjang','340px'],['banner','Banner','Horizontal']] as [$v,$l,$d])
                            @php $sel = old('qr_size', $owner->qr_size ?? 'standard') === $v; @endphp
                            <label class="cursor-pointer">
                                <input type="radio" name="qr_size" value="{{ $v }}" {{ $sel ? 'checked' : '' }} class="sr-only">
                                <div class="p-2 rounded-xl border-2 text-center transition {{ $sel ? 'theme-sel' : 'border-stone-200 hover:border-stone-300' }}">
                                    <div class="text-[11px] font-semibold text-stone-900">{{ $l }}</div>
                                    <div class="text-[10px] text-stone-400">{{ $d }}</div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Timezone --}}
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Zona Waktu</label>
                <select name="timezone" class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px] bg-white">
                    @foreach([
                        ['value'=>'Asia/Jakarta',    'label'=>'WIB — Waktu Indonesia Barat (Jakarta, Bandung, Surabaya)'],
                        ['value'=>'Asia/Makassar',   'label'=>'WITA — Waktu Indonesia Tengah (Makassar, Bali, Lombok)'],
                        ['value'=>'Asia/Jayapura',   'label'=>'WIT — Waktu Indonesia Timur (Jayapura, Ambon, Timika)'],
                    ] as $tz)
                    <option value="{{ $tz['value'] }}" {{ old('timezone', $owner->timezone ?? 'Asia/Jakarta') === $tz['value'] ? 'selected' : '' }}>
                        {{ $tz['label'] }}
                    </option>
                    @endforeach
                </select>
            </div>

            {{-- Operational hours --}}
            <div class="mb-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Jam Operasional</label>
                <div class="grid grid-cols-[1fr_auto_1fr] items-end gap-2">
                    <div>
                        <label class="text-xs text-stone-400 mb-1 block">Buka</label>
                        <input type="time" name="open_time" value="{{ old('open_time', $owner->open_time ?? '') }}"
                            class="w-full border border-stone-200 rounded-xl px-3 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    </div>
                    <span class="text-stone-400 pb-3 text-center">—</span>
                    <div>
                        <label class="text-xs text-stone-400 mb-1 block">Tutup</label>
                        <input type="time" name="close_time" value="{{ old('close_time', $owner->close_time ?? '') }}"
                            class="w-full border border-stone-200 rounded-xl px-3 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    </div>
                </div>
                <p class="text-xs text-stone-400 mt-1.5">Kosongkan keduanya untuk selalu buka. Di luar jam ini halaman order pelanggan akan menampilkan pesan tutup.</p>
            </div>

            {{-- Auto-cancel timeout --}}
            <div class="mb-6">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2">Batas Waktu Otomatis Batal</label>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs text-stone-400 mb-1 block">QRIS (menit)</label>
                        <input type="number" name="qris_timeout" min="5" max="180"
                            value="{{ old('qris_timeout', $owner->qris_timeout ?? 30) }}"
                            class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    </div>
                    <div>
                        <label class="text-xs text-stone-400 mb-1 block">Kasir (menit)</label>
                        <input type="number" name="cash_timeout" min="0" max="480"
                            value="{{ old('cash_timeout', $owner->cash_timeout ?? 0) }}"
                            class="w-full border border-stone-200 rounded-xl px-4 py-3 text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                    </div>
                </div>
                <p class="text-xs text-stone-400 mt-1.5">Pesanan QRIS akan batal otomatis jika tidak dibayar. Kasir bisa diisi 0 untuk tidak pernah batal otomatis.</p>
            </div>

            {{-- Landing page text --}}
            <div class="mb-4 border-t border-stone-100 pt-4">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                    Teks Halaman Utama
                </label>
                <div class="space-y-3">
                    <div>
                        <label class="text-xs text-stone-400 mb-1 block">Tagline <span class="text-stone-300">(contoh: Coffee · Food · Vibes)</span></label>
                        <input type="text" name="landing_tagline" maxlength="80"
                            value="{{ old('landing_tagline', $owner->landing_tagline ?? '') }}"
                            placeholder="Coffee · Food · Vibes"
                            class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 placeholder-stone-300 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition text-sm">
                    </div>
                    <div>
                        <label class="text-xs text-stone-400 mb-1 block">Heading utama</label>
                        <input type="text" name="landing_heading" maxlength="60"
                            value="{{ old('landing_heading', $owner->landing_heading ?? '') }}"
                            placeholder="Tempat nongkrong favorit."
                            class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 placeholder-stone-300 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition text-sm">
                    </div>
                    <div>
                        <label class="text-xs text-stone-400 mb-1 block">Deskripsi</label>
                        <textarea name="landing_description" maxlength="200" rows="2"
                            placeholder="Pesan kopi dan makanan favoritmu, bayar cashless, tinggal duduk santai."
                            class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 placeholder-stone-300 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition text-sm resize-none">{{ old('landing_description', $owner->landing_description ?? '') }}</textarea>
                    </div>
                    <div>
                        <label class="text-xs text-stone-400 mb-1 block">Sub-line <span class="text-stone-300">(teks kecil di bawah judul, contoh: dari biji, sampai cangkir.)</span></label>
                        <input type="text" name="landing_subline" maxlength="120"
                            value="{{ old('landing_subline', $owner->landing_subline ?? '') }}"
                            placeholder="dari biji, sampai cangkir."
                            class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 placeholder-stone-300 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition text-sm">
                    </div>
                    <div>
                        <label class="text-xs text-stone-400 mb-1 block">Quote <span class="text-stone-300">(kalimat inspiratif di atas langkah pesan)</span></label>
                        <input type="text" name="landing_quote" maxlength="120"
                            value="{{ old('landing_quote', $owner->landing_quote ?? '') }}"
                            placeholder="Setiap tegukan dimulai dari sini."
                            class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-stone-900 placeholder-stone-300 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition text-sm">
                    </div>
                </div>
            </div>

            {{-- Notification tone --}}
            <div class="mb-6">
                <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0"/></svg>
                    Notifikasi Pesanan Baru
                </label>
                @php $currentTone = old('notification_tone', $owner->notification_tone ?? 'sound'); @endphp
                <div class="space-y-2">
                    <label class="flex items-center gap-3 cursor-pointer p-3 rounded-xl border hover:bg-stone-50 transition tone-radio-label {{ $currentTone === 'sound' ? 'theme-sel' : 'border-stone-200' }}">
                        <input type="radio" name="notification_tone" value="sound"
                            {{ $currentTone === 'sound' ? 'checked' : '' }}
                            class="sr-only">
                        <div class="flex-1">
                            <span class="text-sm font-medium text-stone-900">Putar suara notifikasi</span>
                            <span class="text-xs text-stone-400 ml-2">Berbunyi saat ada pesanan baru</span>
                        </div>
                        <button type="button" onclick="previewTone()"
                            class="text-xs text-stone-700 hover:text-stone-900 font-medium px-2 py-1 rounded-lg hover:bg-stone-100 transition">
                            ▶ Test
                        </button>
                    </label>
                    <label class="flex items-center gap-3 cursor-pointer p-3 rounded-xl border hover:bg-stone-50 transition tone-radio-label {{ $currentTone === 'none' ? 'theme-sel' : 'border-stone-200' }}">
                        <input type="radio" name="notification_tone" value="none"
                            {{ $currentTone === 'none' ? 'checked' : '' }}
                            class="sr-only">
                        <div class="flex-1">
                            <span class="text-sm font-medium text-stone-900">Tanpa suara</span>
                            <span class="text-xs text-stone-400 ml-2">Notifikasi visual saja</span>
                        </div>
                    </label>
                </div>
            </div>

            <button type="submit" class="w-full inline-flex items-center justify-center rounded-full theme-btn text-sm font-medium px-5 py-3 min-h-[44px]">
                Simpan Pengaturan
            </button>
        </form>
    </div>

    {{-- Preview / info panel --}}
    <div class="space-y-5">
        <div class="bg-white border border-stone-200 rounded-2xl p-6">
            <h3 class="text-base font-semibold text-stone-900 mb-4 flex items-center gap-2">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="text-stone-400"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
                Preview Logo
            </h3>
            <div id="logoPreview" class="flex items-center gap-4 p-4 bg-stone-50 rounded-xl border border-stone-100">
                @if($owner->cafe_logo)
                <img id="previewImg" src="{{ Storage::url($owner->cafe_logo) }}" alt="Logo" class="w-14 h-14 rounded-xl object-cover border border-stone-200">
                @else
                <div id="previewImg" class="w-14 h-14 rounded-xl theme-btn flex items-center justify-center text-white text-xl font-bold">
                    {{ strtoupper(substr($owner->restaurant_name ?? 'C', 0, 1)) }}
                </div>
                @endif
                <div>
                    <div class="font-semibold text-stone-900">{{ $owner->restaurant_name ?? 'Nama Cafe' }}</div>
                    <div class="text-xs text-stone-400">Tampilan di menu pelanggan</div>
                </div>
            </div>
        </div>

        <div class="bg-white border border-stone-200 rounded-2xl p-6">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <h3 class="text-base font-semibold text-stone-900 flex items-center gap-2">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-stone-400"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="17" width="3" height="4"/><rect x="17" y="14" width="4" height="3"/></svg>
                        Preview QR Code
                    </h3>
                    <p class="text-xs text-stone-400 mt-0.5">Otomatis update saat pilih tema / ukuran</p>
                </div>
                @if(isset($previewCode))
                <a href="/qr/{{ $previewCode }}" target="_blank"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-600 hover:text-stone-900 border border-stone-200 rounded-full px-3 py-1.5 hover:bg-stone-50 transition">
                    Buka penuh ↗
                </a>
                @endif
            </div>
            @if(isset($previewCode))
            <div id="qrSettingsWrap" class="w-full rounded-xl bg-stone-50 border border-stone-100 overflow-hidden flex items-start justify-center">
                <iframe id="qrSettingsFrame"
                    style="border:none; transform-origin:top center; pointer-events:none;"
                    scrolling="no"></iframe>
            </div>
            @else
            <div class="flex flex-col items-center justify-center py-10 gap-3 text-center text-stone-400">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="opacity-40"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="17" width="3" height="4"/><rect x="17" y="14" width="4" height="3"/></svg>
                <div>
                    <p class="text-sm font-medium text-stone-500">Belum ada meja</p>
                    <p class="text-xs mt-0.5">
                        <a href="{{ route('cashier.tables.manage') }}" class="text-stone-900 underline underline-offset-2 hover:no-underline">Tambah meja</a>
                        untuk melihat preview QR Code di sini
                    </p>
                </div>
            </div>
            @endif
        </div>

        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6">
            <h3 class="text-sm font-semibold text-amber-900 mb-2 flex items-center gap-1.5">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0"/></svg>
                Tentang Notifikasi
            </h3>
            <p class="text-xs text-amber-800 leading-relaxed">
                Suara notifikasi akan berbunyi di halaman <strong>Dashboard Kasir</strong> dan <strong>Dapur</strong> ketika ada pesanan baru masuk.
                Pastikan browser mengizinkan autoplay audio setelah interaksi pertama.
            </p>
        </div>

        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-6">
            <h3 class="text-sm font-semibold text-blue-900 mb-2 flex items-center gap-1.5">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                Tentang Jam Operasional
            </h3>
            <p class="text-xs text-blue-800 leading-relaxed">
                Saat di luar jam operasional, halaman menu pelanggan (<code>/meja/...</code>) akan menampilkan pesan bahwa cafe sedang tutup. Pesanan tidak bisa dilakukan.
                Kasir tetap bisa login dan membuat order meski di luar jam operasional.
            </p>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function previewTone() {
    var a = new Audio('/sounds/notification.mp3');
    a.play().catch(function(){});
}

// Tone radio visual state
document.querySelectorAll('input[name="notification_tone"]').forEach(function(r) {
    r.addEventListener('change', function() {
        document.querySelectorAll('.tone-radio-label').forEach(function(l) {
            l.classList.remove('theme-sel');
            l.classList.add('border-stone-200');
        });
        r.closest('.tone-radio-label').classList.remove('border-stone-200');
        r.closest('.tone-radio-label').classList.add('theme-sel');
    });
});

// Live logo preview
document.querySelector('[name="cafe_logo"]')?.addEventListener('change', function(e) {
    const file = e.target.files[0]; if (!file) return;
    const reader = new FileReader();
    reader.onload = function(ev) {
        const container = document.getElementById('logoPreview');
        container.innerHTML = `<img src="${ev.target.result}" class="w-14 h-14 rounded-xl object-cover border border-stone-200">
            <div><div class="font-semibold text-stone-900">{{ $owner->restaurant_name ?? 'Nama Cafe' }}</div>
            <div class="text-xs text-stone-400">Preview baru</div></div>`;
    };
    reader.readAsDataURL(file);
});

// Color picker live hex label
document.getElementById('themeColorPicker')?.addEventListener('input', function() {
    document.getElementById('themeColorHex').textContent = this.value;
});

// QR preview dimensions (must match qrcode.blade.php card CSS widths/heights)
var qrW = { compact:300, standard:360, tall:320, banner:500 };
var qrH = { compact:390, standard:510, tall:620, banner:300 };
var qrPreviewCode = '{{ $previewCode ?? "" }}';

function updateQrPreview() {
    if (!qrPreviewCode) return;
    var frame = document.getElementById('qrSettingsFrame');
    var wrap  = document.getElementById('qrSettingsWrap');
    if (!frame || !wrap) return;
    var theme = document.querySelector('input[name="qr_theme"]:checked')?.value || 'classic';
    var size  = document.querySelector('input[name="qr_size"]:checked')?.value  || 'standard';
    var nW = qrW[size] || 360, nH = qrH[size] || 510;
    var wW = wrap.clientWidth || 300;
    var sc = Math.min((wW - 24) / nW, 300 / nH, 1);
    frame.style.width     = nW + 'px';
    frame.style.height    = nH + 'px';
    frame.style.transform = 'scale(' + sc + ')';
    wrap.style.height     = Math.ceil(nH * sc + 16) + 'px';
    frame.src = '/qr/' + qrPreviewCode + '?theme=' + theme + '&size=' + size + '&embed=1';
}

function updateRadioVisuals(name) {
    document.querySelectorAll('input[name="' + name + '"]').forEach(function(r) {
        var div = r.nextElementSibling;
        if (!div) return;
        if (r.checked) {
            div.classList.add('theme-sel');
            div.classList.remove('border-stone-200');
        } else {
            div.classList.remove('theme-sel');
            div.classList.add('border-stone-200');
        }
    });
}

document.querySelectorAll('input[name="qr_theme"], input[name="qr_size"]').forEach(function(r) {
    r.addEventListener('change', function() {
        updateRadioVisuals(this.name);
        updateQrPreview();
    });
});

window.addEventListener('load', updateQrPreview);
</script>
@endpush

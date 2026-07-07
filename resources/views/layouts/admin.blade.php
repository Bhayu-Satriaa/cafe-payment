@props(['activeMenu' => 'dashboard'])

@php
$user = auth()->user();
$role = $user->role ?? 'cashier';

// Resolve cafe name dynamically
$themeOwner = match($role) {
    'cashier', 'kitchen' => $user->owner,
    'owner'              => $user,
    'superadmin'         => \App\Models\User::where('role', 'owner')->first(),
    default              => null,
};
$cafeName    = $role === 'superadmin' ? 'Admin Platform' : ($themeOwner?->restaurant_name ?? 'Cafe');
$cafeInitial = strtoupper(substr($cafeName, 0, 1));

// Theme color — stored as hex (e.g. #b45309)
$themeHex = $themeOwner?->theme_color ?? '#b45309';
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $themeHex)) $themeHex = '#b45309';
[$r, $g, $b] = array_map(fn($x) => hexdec($x), str_split(ltrim($themeHex, '#'), 2));
$dk = fn(int $c, int $a): int => max(0, $c - $a);
$tBg     = '#1c1917'; // stone-800 - warmer, more modern sidebar
$tActive = $themeHex;
$tAvatar = sprintf('#%02x%02x%02x', $dk($r,40),  $dk($g,40),  $dk($b,40));
$tBorder = '#292524'; // stone-700 - subtle border

// SVG icon helper
$si = fn(string $p) => "<svg width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='1.75' stroke-linecap='round' stroke-linejoin='round'>$p</svg>";

$sidebarNav = match($role) {
    'cashier' => [
        ['name'=>'dashboard','label'=>'Dashboard','route'=>'cashier.dashboard',
         'icon'=>$si('<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>')],
        ['name'=>'open-bill','label'=>'Open Bill','route'=>'cashier.open-bill',
         'icon'=>$si('<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/>')],
        ['name'=>'order','label'=>'Order','route'=>'cashier.order',
         'icon'=>$si('<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><path d="M3 6h18M16 10a4 4 0 01-8 0"/>')],
        ['name'=>'history','label'=>'Riwayat','route'=>'cashier.history',
         'icon'=>$si('<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>')],
    ],
    'kitchen' => [
        ['name'=>'kitchen','label'=>'Dapur','route'=>'kitchen.dashboard',
         'icon'=>$si('<path d="M8.5 2a6.5 6.5 0 000 13h7a6.5 6.5 0 000-13H8.5z"/><path d="M12 15v7M8 22h8"/>')],
    ],
    'owner' => [
        ['name'=>'dashboard','label'=>'Dashboard','route'=>'owner.dashboard',
         'icon'=>$si('<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>')],
        ['name'=>'tables','label'=>'Meja','route'=>'cashier.tables.manage',
         'icon'=>$si('<path d="M3 6h18v2H3zM5 8v10M19 8v10M8 12h8"/>')],
        ['name'=>'menu','label'=>'Menu','route'=>'cashier.menu',
         'icon'=>$si('<path d="M3 5h2M3 10h2M3 15h2M7 5h14M7 10h14M7 15h14"/>')],
        ['name'=>'reports','label'=>'Laporan','route'=>'owner.reports',
         'icon'=>$si('<path d="M18 20V10M12 20V4M6 20v-6"/>')],
        ['name'=>'trend-menu','label'=>'Trend Menu','route'=>'owner.reports.trend-menu',
         'icon'=>$si('<path d="M22 7l-8.5 8.5-5-5L2 17"/><path d="M16 7h6v6"/>')],
        ['name'=>'hpp','label'=>'HPP','route'=>'owner.hpp',
         'icon'=>$si('<path d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>')],
        ['name'=>'qris','label'=>'QRIS','route'=>'owner.qris.index',
         'icon'=>$si('<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h.01M10 15h4"/>')],
        ['name'=>'cashiers','label'=>'Karyawan','route'=>'owner.cashiers',
         'icon'=>$si('<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>')],
        ['name'=>'billing','label'=>'Tagihan','route'=>'owner.billing',
         'icon'=>$si('<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M12 18v-4M10 16h4"/>')],
        ['name'=>'settings','label'=>'Pengaturan','route'=>'owner.settings',
         'icon'=>$si('<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06-.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/>')],
    ],
    'superadmin' => [
        ['name'=>'dashboard','label'=>'Dashboard','route'=>'superadmin.dashboard',
         'icon'=>$si('<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>')],
        ['name'=>'owners','label'=>'Owner','route'=>'superadmin.owners',
         'icon'=>$si('<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>')],
        ['name'=>'transactions','label'=>'Transaksi','route'=>'superadmin.transactions',
         'icon'=>$si('<path d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>')],
        ['name'=>'billing','label'=>'Billing','route'=>'superadmin.billing',
         'icon'=>$si('<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M12 18v-4M10 16h4"/>')],
        ['name'=>'audit-logs','label'=>'Audit Log','route'=>'superadmin.audit-logs',
         'icon'=>$si('<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/>')],
    ],
    default => [],
};

$userInitial = $user ? strtoupper(substr($user->name ?? 'U', 0, 1)) : 'U';
@endphp

<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $cafeName)</title>
    @if($themeOwner?->cafe_logo)
    <link rel="icon" type="image/png" href="{{ Storage::url($themeOwner->cafe_logo) }}">
    @else
    <link rel="icon" href="data:,">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
    :root {
        --sb-bg:     {{ $tBg }};
        --sb-active: {{ $tActive }};
        --sb-avatar: {{ $tAvatar }};
        --sb-border: {{ $tBorder }};
        /* Theme color exposed for content-area use */
        --theme:   {{ $themeHex }};
        --theme-r: {{ $r }};
        --theme-g: {{ $g }};
        --theme-b: {{ $b }};
    }
    /* Use dvh so tablet/mobile browser chrome doesn't cut the sidebar */
    .sb-full-h { height: 100vh; height: 100dvh; }
    .sb-sidebar   { background-color: var(--sb-bg); }
    .sb-header    { border-color: var(--sb-border); }
    .sb-avatar    { background-color: var(--sb-avatar); }
    .sb-nav-active{ background-color: var(--sb-active); }
    /* White-based text — theme color on dark bg has poor contrast */
    .sb-nav-item       { color: rgba(255,255,255,.70); }
    .sb-nav-item:hover { background-color: rgba(255,255,255,.08); color: #fff; }
    .sb-divider        { border-color: var(--sb-border); }
    .sb-sub-text       { color: rgba(255,255,255,.45); }
    .sb-user-btn:hover { background-color: rgba(255,255,255,.08); }
    /* Theme-aware utility classes for content areas */
    .theme-sel  { border-color: var(--theme); background-color: rgba(var(--theme-r),var(--theme-g),var(--theme-b),.07); }
    .theme-accent { accent-color: var(--theme); }
    .theme-link { color: var(--theme); }
    .theme-link:hover { filter: brightness(.8); }
    .theme-btn { background-color: var(--theme); color: #fff; transition: filter .15s; }
    .theme-btn:hover { filter: brightness(.88); }
    </style>
    @stack('styles')
</head>
<body class="bg-stone-50 text-stone-900 antialiased sb-full-h" style="overflow:hidden">

@php
function sidebarItem(array $item, bool $isActive): string {
    $base = 'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors min-h-[44px]';
    $cls  = $isActive ? "$base sb-nav-active text-white" : "$base sb-nav-item";
    return $cls;
}
@endphp

<div style="display:flex;height:100%">

    {{-- Desktop sidebar --}}
    <aside class="hidden lg:flex w-64 sb-sidebar text-white flex-col shrink-0 sb-full-h">
        <div class="h-16 flex items-center gap-3 px-6 border-b sb-header shrink-0">
            <span class="w-8 h-8 rounded-full sb-avatar flex items-center justify-center text-white text-sm font-semibold">{{ $cafeInitial }}</span>
            <div class="leading-tight">
                <div class="font-semibold tracking-tight text-white truncate max-w-[140px]">{{ $cafeName }}</div>
                <div class="text-[10px] uppercase tracking-widest sb-sub-text">{{ ucfirst($role) }}</div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-0.5">
            @foreach ($sidebarNav as $item)
            @php $isActive = $activeMenu === $item['name']; @endphp
            <a href="{{ route($item['route'], $item['params'] ?? []) }}"
               class="{{ $isActive ? 'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors min-h-[44px] sb-nav-active text-white' : 'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors min-h-[44px] sb-nav-item' }}">
                <span class="w-5 h-5 shrink-0">{!! $item['icon'] !!}</span>
                <span class="flex-1">{{ $item['label'] }}</span>
                @if($item['name'] === 'dashboard' && in_array($role, ['cashier', 'kitchen']))
                <span class="nav-order-badge hidden w-5 h-5 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center shrink-0"></span>
                @endif
            </a>
            @endforeach
        </nav>

        <div class="p-3 border-t sb-divider shrink-0 space-y-1">
            <a href="{{ route('profile.edit') }}"
               class="sb-user-btn flex items-center gap-3 rounded-xl px-3 py-2.5 transition cursor-pointer">
                <div class="w-9 h-9 rounded-full sb-avatar flex items-center justify-center text-sm font-bold text-white shrink-0">
                    {{ $userInitial }}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-semibold text-white truncate">{{ $user->name ?? '-' }}</div>
                    <div class="text-xs sb-sub-text truncate">{{ $user->email ?? '' }}</div>
                </div>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="shrink-0 opacity-40">
                    <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4z"/>
                </svg>
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                    class="sb-user-btn w-full flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 transition text-xs font-medium sb-sub-text hover:text-white min-h-[40px]">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile drawer sidebar --}}
    <aside id="sidebar" class="fixed top-0 left-0 z-40 w-64 sb-sidebar text-white flex flex-col transition-transform duration-200 -translate-x-full lg:hidden sb-full-h">
        <div class="h-16 flex items-center gap-3 px-6 border-b sb-header shrink-0">
            <span class="w-8 h-8 rounded-full sb-avatar flex items-center justify-center text-white text-sm font-semibold">{{ $cafeInitial }}</span>
            <div class="leading-tight">
                <div class="font-semibold tracking-tight text-white truncate max-w-[140px]">{{ $cafeName }}</div>
                <div class="text-[10px] uppercase tracking-widest sb-sub-text">{{ ucfirst($role) }}</div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-0.5">
            @foreach ($sidebarNav as $item)
            @php $isActive = $activeMenu === $item['name']; @endphp
            <a href="{{ route($item['route'], $item['params'] ?? []) }}"
               class="{{ $isActive ? 'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors min-h-[44px] sb-nav-active text-white' : 'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors min-h-[44px] sb-nav-item' }}">
                <span class="w-5 h-5 shrink-0">{!! $item['icon'] !!}</span>
                <span class="flex-1">{{ $item['label'] }}</span>
                @if($item['name'] === 'dashboard' && in_array($role, ['cashier', 'kitchen']))
                <span class="nav-order-badge hidden w-5 h-5 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center shrink-0"></span>
                @endif
            </a>
            @endforeach
        </nav>

        <div class="p-3 border-t sb-divider shrink-0 space-y-1">
            <a href="{{ route('profile.edit') }}"
               class="sb-user-btn flex items-center gap-3 rounded-xl px-3 py-2.5 transition cursor-pointer">
                <div class="w-9 h-9 rounded-full sb-avatar flex items-center justify-center text-sm font-bold text-white shrink-0">
                    {{ $userInitial }}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-semibold text-white truncate">{{ $user->name ?? '-' }}</div>
                    <div class="text-xs sb-sub-text truncate">{{ $user->email ?? '' }}</div>
                </div>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="shrink-0 opacity-40">
                    <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4z"/>
                </svg>
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                    class="sb-user-btn w-full flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 transition text-xs font-medium sb-sub-text hover:text-white min-h-[40px]">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Sidebar overlay for mobile --}}
    <div id="sidebarOverlay" class="fixed inset-0 z-30 bg-stone-900/60 transition-opacity opacity-0 pointer-events-none lg:hidden" onclick="toggleSidebar()"></div>

    {{-- Main content --}}
    <div class="flex-1 min-w-0 flex flex-col" style="overflow-y:auto">

        {{-- Top bar (mobile only) --}}
        <header class="lg:hidden sticky top-0 z-20 sb-sidebar border-b sb-header h-16 flex items-center px-4 gap-3 shrink-0">
            <button onclick="toggleSidebar()" class="w-10 h-10 -ml-2 rounded-lg sb-nav-item flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-full sb-avatar flex items-center justify-center text-white text-xs font-semibold">{{ $cafeInitial }}</span>
                <span class="font-semibold tracking-tight text-white truncate max-w-[180px]">{{ $cafeName }}</span>
            </div>
        </header>

        {{-- Page header --}}
        @hasSection('header')
        <div class="bg-white border-b border-stone-200/70 px-6 sm:px-8 py-5">
            <h1 class="text-xl sm:text-2xl font-semibold text-stone-900 tracking-tight">@yield('header')</h1>
            @hasSection('subtitle')
            <p class="text-sm text-stone-500 mt-1">@yield('subtitle')</p>
            @endif
        </div>
        @endif

        {{-- Flash messages --}}
        @if (session('success') || session('error') || session('just_cancelled'))
        <div class="px-6 sm:px-8 pt-5 space-y-2">
            @if (session('success'))
            <div class="flex items-center gap-3 rounded-lg border border-emerald-200/70 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-800">
                <span class="flex-1">{{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 leading-none">&times;</button>
            </div>
            @endif
            @if (session('error'))
            <div class="flex items-center gap-3 rounded-lg border border-red-200/70 bg-red-50/80 px-4 py-3 text-sm text-red-700">
                <span class="flex-1">{{ session('error') }}</span>
                <button onclick="this.parentElement.remove()" class="text-red-500 hover:text-red-700 leading-none">&times;</button>
            </div>
            @endif
            @if ($errors->any())
            <div class="rounded-lg border border-red-200/70 bg-red-50/80 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
        @endif

        {{-- Sound + notification unlock banner (cashier/kitchen only) --}}
        @if(in_array($role, ['cashier', 'kitchen']))
        <div id="notifSetupBanner" class="hidden mx-6 sm:mx-8 mt-4">
            <button onclick="setupNotifAndSound()" class="w-full flex items-center gap-3 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-xl px-4 py-3 transition-colors text-left">
                <span class="text-xl shrink-0">🔔</span>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-amber-900">Tap di sini untuk aktifkan suara & notifikasi pesanan</p>
                    <p class="text-xs text-amber-700 mt-0.5">Diperlukan agar bunyi dan notifikasi desktop berfungsi</p>
                </div>
                <span class="shrink-0 text-xs font-semibold bg-amber-700 text-white rounded-full px-3 py-1.5">Aktifkan</span>
            </button>
        </div>
        <script>
        // Satu audio element global — Android hanya percaya element yang sudah di-play
        // lewat user gesture, jadi kita reuse elemen yang sama untuk semua notifikasi.
        window._audioUnlocked = false;
        window._notifAudio = new Audio('/sounds/notification.mp3');
        window._notifAudio.preload = 'auto';

        function _tryUnlock(playReal) {
            try {
                var a = window._notifAudio;
                a.currentTime = 0;
                a.volume = playReal ? 1 : 0.001;
                var p = a.play();
                if (p) p.then(function() {
                    window._audioUnlocked = true;
                    localStorage.setItem('cafe_audio_ok', '1');
                    if (!playReal) { a.pause(); a.volume = 1; }
                    window._pendingTone = false;
                }).catch(function(){});
            } catch(e) {}
        }

        // Global play function — semua halaman pakai ini, bukan new Audio() sendiri-sendiri.
        window.playNotifSound = function() {
            if (!window._audioUnlocked) { window._pendingTone = true; return; }
            try {
                var a = window._notifAudio;
                a.currentTime = 0;
                a.volume = 1;
                a.play().catch(function() { window._pendingTone = true; });
            } catch(e) {}
        };

        // Probe saat load, unlock pasti saat gesture pertama
        _tryUnlock(false);
        var _gestureHandler = function() {
            if (window._audioUnlocked) {
                ['click','touchstart','keydown'].forEach(function(ev) {
                    document.removeEventListener(ev, _gestureHandler, true);
                });
                return;
            }
            _tryUnlock(window._pendingTone || false);
        };
        ['click','touchstart','keydown'].forEach(function(ev) {
            document.addEventListener(ev, _gestureHandler, true);
        });

        // Banner muncul HANYA kalau user belum pernah mengaktifkan (sekali seumur browser)
        (function() {
            var b = document.getElementById('notifSetupBanner');
            if (b && !localStorage.getItem('cafe_audio_ok')) b.classList.remove('hidden');
        })();

        function setupNotifAndSound() {
            localStorage.setItem('cafe_audio_ok', '1');
            window._pendingTone = true;
            _tryUnlock(true);
            if ('Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission();
            }
            var banner = document.getElementById('notifSetupBanner');
            if (banner) banner.remove();
        }

        // Screen Wake Lock — cegah layar tablet mati otomatis
        if ('wakeLock' in navigator) {
            // Android Chrome / Firefox: pakai Wake Lock API
            var _wl = null;
            function _requestWakeLock() {
                if (_wl) return;
                navigator.wakeLock.request('screen').then(function(lock) {
                    _wl = lock;
                    lock.addEventListener('release', function() { _wl = null; });
                }).catch(function(){});
            }
            _requestWakeLock();
            document.addEventListener('visibilitychange', function() {
                if (!document.hidden) _requestWakeLock();
            });
        } else {
            // iOS Safari fallback: video mute+loop mencegah layar tidur
            var _nsVideo = document.createElement('video');
            _nsVideo.src = '/no-sleep.mp4';
            _nsVideo.setAttribute('muted', '');
            _nsVideo.setAttribute('playsinline', '');
            _nsVideo.setAttribute('loop', '');
            _nsVideo.muted = true;
            _nsVideo.style.cssText = 'position:fixed;width:1px;height:1px;opacity:0;pointer-events:none;top:0;left:0';
            document.body.appendChild(_nsVideo);

            var _nsStarted = false;
            function _startNoSleep() {
                if (_nsStarted) return;
                _nsVideo.play().then(function() { _nsStarted = true; }).catch(function(){});
            }
            // Harus dipicu dari gesture — bisa barengan dengan gesture audio unlock
            ['click','touchstart'].forEach(function(ev) {
                document.addEventListener(ev, _startNoSleep, { capture: true });
            });
            document.addEventListener('visibilitychange', function() {
                if (!document.hidden && _nsStarted) _nsVideo.play().catch(function(){});
            });
        }
        </script>
        @endif

        {{-- Page content --}}
        <main class="flex-1 px-6 sm:px-8 py-6 sm:py-8">
            @yield('content')
        </main>
    </div>
</div>

@if(in_array($role, ['cashier', 'kitchen']))
<script>
window.updateOrderBadge = function(count) {
    document.querySelectorAll('.nav-order-badge').forEach(function(el) {
        if (count > 0) {
            el.textContent = count > 99 ? '99+' : count;
            el.classList.remove('hidden');
        } else {
            el.classList.add('hidden');
        }
    });
};


window.notifyNewOrder = function(count) {
    // Desktop notification — works even when browser minimized
    if ('Notification' in window && Notification.permission === 'granted' && document.hidden) {
        try {
            new Notification('🔔 Pesanan Baru', {
                body: count > 1 ? count + ' pesanan baru masuk' : 'Ada pesanan baru masuk',
                icon: '/favicon.ico',
                tag: 'new-order',
                renotify: true,
            });
        } catch(e) {}
    }
};

@if(!in_array($activeMenu, ['dashboard', 'kitchen']))
(function() {
    var tone = @json($siteOwner?->notification_tone ?? 'sound');
    var pendingSound = false;
    var seenIds = new Set(JSON.parse(localStorage.getItem('cafe_seen_ids') || '[]'));
    var pollTimer = null;
    var firstPoll = true;

    function playSound() {
        if (tone === 'none') return;
        if (!window._audioUnlocked) { pendingSound = true; window._pendingTone = true; return; }
        window.playNotifSound();
    }

    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            if (pendingSound) { pendingSound = false; playSound(); }
            clearTimeout(pollTimer);
            doPoll();
        }
    });

    async function doPoll() {
        try {
            var resp = await fetch('{{ route("cashier.dashboard.data") }}', {
                credentials: 'same-origin',
                cache: 'no-store',
            });
            // Session expired / logged out — reload to show login page
            if (resp.status === 401 || (resp.redirected && resp.url.includes('/login'))) { location.reload(); return; }
            if (!resp.ok) { pollTimer = setTimeout(doPoll, 15000); return; }
            var data = await resp.json();

            // Poll pertama: anggap semua order yang sudah ada sebagai "terlihat"
            // tanpa membunyikan alarm (hindari notifikasi palsu saat localStorage kosong).
            if (firstPoll) {
                data.orders.forEach(function(o) { seenIds.add(o.id); });
                var seeded = [...seenIds];
                if (seeded.length > 500) seeded = seeded.slice(seeded.length - 500);
                seenIds = new Set(seeded);
                localStorage.setItem('cafe_seen_ids', JSON.stringify(seeded));
                firstPoll = false;
                window.updateOrderBadge(data.stats.pending);
                pollTimer = setTimeout(doPoll, 15000);
                return;
            }

            var newCount = 0, newVerify = 0;
            data.orders.forEach(function(o) {
                if (!seenIds.has(o.id)) {
                    newCount++;
                    if (o.payment_status === 'awaiting_verification') newVerify++;  // QRIS dibayar, perlu cek kasir
                }
            });
            if (newCount > 0) {
                data.orders.forEach(function(o) { seenIds.add(o.id); });
                var arr = [...seenIds];
                if (arr.length > 500) arr = arr.slice(arr.length - 500);
                seenIds = new Set(arr);
                localStorage.setItem('cafe_seen_ids', JSON.stringify(arr));
                // Bunyi/notif hanya untuk QRIS yang menunggu verifikasi (bayar tunai = orang datang sendiri)
                if (newVerify > 0) {
                    playSound();
                    window.notifyNewOrder(newVerify);
                }
            }
            window.updateOrderBadge(data.stats.pending);
        } catch(e) {}
        pollTimer = setTimeout(doPoll, 15000);
    }

    doPoll();
})();
@endif
</script>
@endif

<script>
function toggleSidebar() {
    var sb = document.getElementById('sidebar');
    var ov = document.getElementById('sidebarOverlay');
    var isOpen = !sb.classList.contains('-translate-x-full');
    if (isOpen) {
        sb.classList.add('-translate-x-full');
        ov.classList.add('opacity-0', 'pointer-events-none');
        ov.classList.remove('opacity-100');
    } else {
        sb.classList.remove('-translate-x-full');
        ov.classList.remove('opacity-0', 'pointer-events-none');
        ov.classList.add('opacity-100');
    }
}
</script>

@stack('scripts')
</body>
</html>

@php $activeMenu = 'kitchen'; @endphp
@extends('layouts.admin')

@section('title', 'Dapur')
@section('header', 'Dapur')

@php
$batches = $batches ?? collect();
$kdsStats = $stats ?? ['pending_items' => 0, 'done_items' => 0, 'active_batches' => 0];
$station = $station ?? null;
@endphp

@section('content')

@if($station && $station !== 'all')
<div class="mb-4 px-4 py-2.5 bg-blue-50 border border-blue-200/70 rounded-lg text-sm font-medium text-blue-700">
    Stasiun: <strong>{{ $station === 'bar' ? '☕ Bar (Minuman)' : '🍳 Dapur (Makanan)' }}</strong>
</div>
@elseif(!$station)
<div class="mb-4 px-4 py-2.5 bg-stone-50 border border-stone-200/70 rounded-lg text-sm font-medium text-stone-600">
    👁️ Melihat semua stasiun (Owner/Admin)
</div>
@endif

<div class="grid grid-cols-3 gap-3 mb-5">
    <div class="bg-white border border-stone-200/70 rounded-lg p-4 text-center">
        <div id="kds-stats-batches" class="text-3xl font-light text-stone-900 tabular-nums">{{ $kdsStats['active_batches'] }}</div>
        <div class="text-xs text-stone-500 font-medium mt-1">Antrian</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4 text-center">
        <div id="kds-stats-pending" class="text-3xl font-light text-amber-600 tabular-nums">{{ $kdsStats['pending_items'] }}</div>
        <div class="text-xs text-stone-500 font-medium mt-1">Belum Selesai</div>
    </div>
    <div class="bg-white border border-stone-200/70 rounded-lg p-4 text-center">
        <div id="kds-stats-done" class="text-3xl font-light text-emerald-700 tabular-nums">{{ $kdsStats['done_items'] }}</div>
        <div class="text-xs text-stone-500 font-medium mt-1">Sudah Selesai</div>
    </div>
</div>

@if($batches->count() === 0)
<div id="kdsEmpty" class="bg-white border border-stone-200/70 rounded-lg p-16 text-center">
    <div class="text-5xl mb-4 opacity-30">🍳</div>
    <p class="text-lg font-semibold text-stone-900">Tidak Ada Antrian Masak</p>
    <p class="text-sm text-stone-500 mt-1">Semua pesanan sudah selesai</p>
</div>
<div id="kdsOrders" class="hidden"></div>
@else
<div id="kdsEmpty" class="hidden"></div>
<div id="kdsOrders" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
    @foreach($batches as $batch)
    <div class="bg-white border border-stone-200/70 rounded-lg p-5 batch-card">
        <div class="flex items-start justify-between mb-3">
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2">
                    <span class="text-lg font-semibold text-stone-900 tracking-tight">{{ $batch['item_name'] }}</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-stone-900 text-white">x{{ $batch['total_quantity'] }}</span>
                </div>
                @if($batch['size'] || $batch['temperature'] || $batch['sugar_level'])
                <div class="flex gap-1 mt-1.5 flex-wrap">
                    @if($batch['size'])<span class="bg-stone-100 text-stone-600 text-xs px-2 py-0.5 rounded-md font-medium">{{ $batch['size'] }}</span>@endif
                    @if($batch['temperature'])<span class="text-xs px-2 py-0.5 rounded-md font-medium {{ $batch['temperature'] === 'hot' ? 'bg-red-50 text-red-700' : 'bg-blue-50 text-blue-700' }}">{{ $batch['temperature'] === 'hot' ? 'Hot' : 'Cold' }}</span>@endif
                    @if($batch['sugar_level'])<span class="text-xs px-2 py-0.5 rounded-md font-medium {{ $batch['sugar_level'] === 'normal' ? 'bg-stone-100 text-stone-600' : 'bg-amber-50 text-amber-700' }}">{{ $batch['sugar_level'] === 'normal' ? 'Normal' : ($batch['sugar_level'] === 'less' ? 'Less' : 'No Sugar') }}</span>@endif
                </div>
                @endif
                @if(count($batch['addons']) > 0)
                <div class="text-xs text-stone-500 mt-1.5">➕ {{ implode(' · ', $batch['addons']) }}</div>
                @endif
                @if($batch['item_notes'])
                <div class="text-xs text-amber-700 mt-1 italic">📝 {{ $batch['item_notes'] }}</div>
                @endif
            </div>
            @php $elapsed = now()->diffInSeconds(\Carbon\Carbon::createFromTimestamp($batch['first_created_at'])); $em = intdiv($elapsed,60); $es = $elapsed%60; @endphp
            <div class="text-sm font-semibold text-stone-700 whitespace-nowrap elapsed ml-3" data-created="{{ $batch['first_created_at'] }}">{{ $em > 0 ? $em.'m ' : '' }}{{ $es }}s</div>
        </div>

        <div class="text-sm text-stone-600 bg-stone-50 rounded-lg px-4 py-2.5 mb-3">
            🪑 {{ $batch['table_breakdown'] }}
        </div>

        <form action="{{ route('kitchen.batch.done') }}" method="POST" class="batch-done-form">
            @csrf
            @foreach($batch['order_item_ids'] as $id)
            <input type="hidden" name="order_item_ids[]" value="{{ $id }}">
            @endforeach
            <button type="submit" class="w-full inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm py-3 min-h-[44px] transition-colors">
                ✓ Selesai x{{ $batch['total_quantity'] }}
            </button>
        </form>
    </div>
    @endforeach
</div>
@endif

@push('scripts')
<script>
@php
$user = auth()->user();
$notifTone = $user->isOwner() ? ($user->notification_tone ?? 'sound') : ($user->owner?->notification_tone ?? 'sound');
@endphp

var notifTone = @json($notifTone);
var seenBatchKeys = new Set(@json($batches->pluck('item_name')->toArray()));
var pendingNotification = false;

function playNotificationTone(tone) {
    if (tone === 'none') return;
    if (!window._audioUnlocked) { pendingNotification = true; window._pendingTone = true; return; }
    window.playNotifSound();
}

document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
        if (pendingNotification && notifTone !== 'none' && window._audioUnlocked) {
            pendingNotification = false;
            window.playNotifSound();
        }
        kdsPoll();
    }
});

function escapeHtml(s) { if(!s)return''; return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

function formatElapsed(timestamp) {
    var diff = Math.floor(Date.now()/1000) - timestamp;
    var m = Math.floor(diff/60), s = diff%60;
    return m > 0 ? m+'m '+s+'s' : s+'s';
}

function elapsedClass(timestamp) {
    var diff = Math.floor(Date.now()/1000) - timestamp;
    var m = Math.floor(diff/60);
    return m>=10 ? 'text-red-600' : m>=5 ? 'text-amber-700' : 'text-stone-500';
}

async function kdsPoll() {
    try {
        const resp = await fetch('{{ route("kitchen.dashboard.data") }}', {
            credentials: 'same-origin',
            cache: 'no-store',
        });
        if (resp.status === 401 || (resp.redirected && resp.url.includes('/login'))) { location.reload(); return; }
        if (!resp.ok) return;
        const data = await resp.json();

        document.getElementById('kds-stats-batches').textContent = data.stats.active_batches ?? 0;
        document.getElementById('kds-stats-pending').textContent = data.stats.pending_items ?? 0;
        document.getElementById('kds-stats-done').textContent = data.stats.done_items ?? 0;

        var container = document.getElementById('kdsOrders');
        var emptyState = document.getElementById('kdsEmpty');

        if (!data.batches || !data.batches.length) {
            container.className = 'hidden';
            emptyState.className = 'bg-white border border-stone-200 rounded-2xl p-16 text-center';
            emptyState.innerHTML = '<div class="text-5xl mb-4 opacity-30">🍳</div><p class="text-lg font-light text-stone-900">Tidak Ada Antrian Masak</p><p class="text-sm text-stone-500 mt-1">Semua pesanan sudah selesai</p>';
            return;
        }

        emptyState.className = 'hidden';
        container.className = 'grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4';

        var hasNew = false;
        data.batches.forEach(function(b) { if (!seenBatchKeys.has(b.item_name)) hasNew = true; });
        if (hasNew) {
            data.batches.forEach(function(b) { seenBatchKeys.add(b.item_name); });
            playNotificationTone(notifTone);
        }

        var csrfToken = '{{ csrf_token() }}';
        var batchDoneUrl = '{{ route("kitchen.batch.done") }}';

        var html = '';
        data.batches.forEach(function(b) {
            var tags = '';
            if (b.size) tags += '<span class="bg-stone-100 text-stone-600 text-xs px-2 py-0.5 rounded-full font-medium">'+escapeHtml(b.size)+'</span>';
            if (b.temperature) tags += '<span class="text-xs px-2 py-0.5 rounded-full font-medium '+(b.temperature==='hot'?'bg-red-50 text-red-700':'bg-blue-50 text-blue-700')+'">'+(b.temperature==='hot'?'Hot':'Cold')+'</span>';
            if (b.sugar_level) tags += '<span class="text-xs px-2 py-0.5 rounded-full font-medium '+(b.sugar_level==='normal'?'bg-stone-100 text-stone-600':'bg-amber-50 text-amber-700')+'">'+(b.sugar_level==='normal'?'Normal':b.sugar_level==='less'?'Less':'No Sugar')+'</span>';

            var addons = b.addons && b.addons.length ? '<div class="text-xs text-stone-500 mt-1.5">➕ '+b.addons.map(function(a){return escapeHtml(a)}).join(' · ')+'</div>' : '';
            var note = b.item_notes ? '<div class="text-xs text-amber-700 mt-1 italic">📝 '+escapeHtml(b.item_notes)+'</div>' : '';

            var hiddenInputs = '';
            b.order_item_ids.forEach(function(id) { hiddenInputs += '<input type="hidden" name="order_item_ids[]" value="'+id+'">'; });

            html += '<div class="bg-white border border-stone-200 rounded-2xl p-5 batch-card">' +
                '<div class="flex items-start justify-between mb-3">' +
                '<div class="flex-1 min-w-0">' +
                '<div class="flex items-center gap-2">' +
                '<span class="text-lg font-semibold text-stone-900 tracking-tight">'+escapeHtml(b.item_name)+'</span>' +
                '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-stone-900 text-white">x'+b.total_quantity+'</span>' +
                '</div>' +
                (tags ? '<div class="flex gap-1 mt-1.5 flex-wrap">'+tags+'</div>' : '') +
                addons + note +
                '</div>' +
                '<div class="text-sm font-semibold whitespace-nowrap elapsed ml-3 '+elapsedClass(b.first_created_at)+'" data-created="'+b.first_created_at+'">'+formatElapsed(b.first_created_at)+'</div>' +
                '</div>' +
                '<div class="text-sm text-stone-600 bg-stone-50 rounded-xl px-4 py-2.5 mb-3">🪑 '+escapeHtml(b.table_breakdown)+'</div>' +
                '<form action="'+batchDoneUrl+'" method="POST" class="batch-done-form"><input type="hidden" name="_token" value="'+csrfToken+'">' + hiddenInputs +
                '<button type="submit" class="w-full inline-flex items-center justify-center rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm py-3 min-h-[44px] transition-colors">✓ Selesai x'+b.total_quantity+'</button></form>' +
                '</div>';
        });
        container.innerHTML = html;
        tickElapsed();
    } catch(e) {}
}

setInterval(kdsPoll, 3000);
kdsPoll();

function tickElapsed() {
    document.querySelectorAll('.elapsed').forEach(function(el) {
        var created = parseInt(el.getAttribute('data-created'));
        if (!created) return;
        var diff = Math.floor(Date.now()/1000) - created;
        var m = Math.floor(diff/60), s = diff%60;
        var c = m>=10?'text-red-600':m>=5?'text-amber-700':'text-stone-500';
        el.textContent = m>0 ? m+'m '+s+'s' : s+'s';
        el.className = 'text-sm font-semibold whitespace-nowrap elapsed ml-3 '+c;
    });
}
setInterval(tickElapsed, 1000);
</script>
@endpush
@endsection

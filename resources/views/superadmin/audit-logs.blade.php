@php $activeMenu = 'audit-logs'; @endphp

@extends('layouts.admin')

@section('header', 'Audit Logs')

@section('content')
<div class="mb-5">
    <h1 class="text-xl font-semibold text-stone-900">Audit Logs</h1>
    <p class="text-sm text-stone-500 mt-0.5">Catatan aktivitas sistem</p>
</div>

<form method="GET" action="{{ route('superadmin.audit-logs') }}" class="bg-white border border-stone-200/70 rounded-lg p-5 mb-5">
    <div class="grid grid-cols-1 md:grid-cols-[1fr_1fr_auto] gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2" for="action">Aksi</label>
            <select name="action" id="action" class="w-full border border-stone-200/70 rounded-xl px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                <option value="">Semua Aksi</option>
                <option value="created" {{ request('action') == 'created' ? 'selected' : '' }}>Created</option>
                <option value="updated" {{ request('action') == 'updated' ? 'selected' : '' }}>Updated</option>
                <option value="deleted" {{ request('action') == 'deleted' ? 'selected' : '' }}>Deleted</option>
                <option value="login" {{ request('action') == 'login' ? 'selected' : '' }}>Login</option>
                <option value="logout" {{ request('action') == 'logout' ? 'selected' : '' }}>Logout</option>
                <option value="reset_password" {{ request('action') == 'reset_password' ? 'selected' : '' }}>Reset Password</option>
                <option value="toggle_status" {{ request('action') == 'toggle_status' ? 'selected' : '' }}>Ubah Status</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-500 uppercase tracking-wider mb-2" for="entity_type">Entitas</label>
            <select name="entity_type" id="entity_type" class="w-full border border-stone-200/70 rounded-xl px-3 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:ring-1 focus:ring-stone-900 outline-none transition min-h-[44px]">
                <option value="">Semua Entitas</option>
                <option value="user" {{ request('entity_type') == 'user' ? 'selected' : '' }}>User</option>
                <option value="order" {{ request('entity_type') == 'order' ? 'selected' : '' }}>Order</option>
                <option value="menu" {{ request('entity_type') == 'menu' ? 'selected' : '' }}>Menu</option>
                <option value="restaurant" {{ request('entity_type') == 'restaurant' ? 'selected' : '' }}>Restoran</option>
                <option value="payment" {{ request('entity_type') == 'payment' ? 'selected' : '' }}>Pembayaran</option>
                <option value="table" {{ request('entity_type') == 'table' ? 'selected' : '' }}>Meja</option>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Filter</button>
            <a href="{{ route('superadmin.audit-logs') }}" class="inline-flex items-center justify-center rounded-lg border border-stone-200/70 text-stone-700 hover:bg-stone-50 text-sm font-medium px-5 py-2.5 min-h-[44px] transition-colors">Reset</a>
        </div>
    </div>
</form>

<div class="bg-white border border-stone-200/70 rounded-lg p-5">
    <div class="overflow-x-auto -mx-2">
        <table class="w-full">
            <thead>
                <tr class="border-b border-stone-200/70">
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Waktu</th>
                    <th class="hidden sm:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">User</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Aksi</th>
                    <th class="hidden md:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Entitas</th>
                    <th class="hidden md:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">ID</th>
                    <th class="text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">Deskripsi</th>
                    <th class="hidden lg:table-cell text-left text-xs font-medium text-stone-500 uppercase tracking-wider px-2 py-3">IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs ?? [] as $log)
                @php
                $action = $log->action ?? $log->event ?? $log->description ?? 'unknown';
                $actionStr = strtolower($action);
                $badgeCls = match(true) {
                    str_contains($actionStr, 'create') || $actionStr === 'created' => 'bg-emerald-50 text-emerald-700',
                    str_contains($actionStr, 'update') || $actionStr === 'updated' => 'bg-stone-100 text-stone-700',
                    str_contains($actionStr, 'delete') || $actionStr === 'deleted' => 'bg-red-50 text-red-700',
                    str_contains($actionStr, 'login') => 'bg-amber-50 text-amber-700',
                    str_contains($actionStr, 'logout') => 'bg-stone-100 text-stone-600',
                    str_contains($actionStr, 'reset') || str_contains($actionStr, 'password') => 'bg-amber-50 text-amber-700',
                    str_contains($actionStr, 'toggle') || str_contains($actionStr, 'status') => 'bg-amber-50 text-amber-700',
                    default => 'bg-stone-100 text-stone-600',
                };
                @endphp
                <tr class="border-b border-stone-100">
                    <td class="px-2 py-3 text-stone-500 whitespace-nowrap text-sm tabular-nums">
                        {{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s') : '-' }}
                    </td>
                    <td class="hidden sm:table-cell px-2 py-3 font-semibold text-stone-900">{{ $log->user_name ?? $log->user->name ?? $log->causer->name ?? '-' }}</td>
                    <td class="px-2 py-3">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badgeCls }}">{{ ucfirst($actionStr) }}</span>
                    </td>
                    <td class="hidden md:table-cell px-2 py-3">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-stone-600">{{ $log->entity_type ?? $log->subject_type ?? '-' }}</span>
                    </td>
                    <td class="hidden md:table-cell px-2 py-3 text-stone-500 tabular-nums">
                        {{ $log->entity_id ?? $log->subject_id ?? $log->log_name ?? '-' }}
                    </td>
                    <td class="px-2 py-3">
                        <span class="max-w-[200px] sm:max-w-[260px] overflow-hidden text-ellipsis whitespace-nowrap block text-stone-500" title="{{ strip_tags($log->description ?? '') }}">
                            {{ Str::limit(strip_tags($log->description ?? $log->properties ?? '-'), 80) }}
                        </span>
                    </td>
                    <td class="hidden lg:table-cell px-2 py-3">
                        <span class="font-mono text-stone-500 text-sm tabular-nums">{{ $log->ip_address ?? $log->ip ?? '-' }}</span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="py-12 px-2 text-center text-stone-500">Tidak ada log ditemukan</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(($logs ?? null) && $logs->hasPages())
    <div class="mt-5 pt-4 border-t border-stone-200/70">
        <div class="text-center mb-2 text-sm text-stone-500 tabular-nums">
            Menampilkan {{ $logs->firstItem() }} - {{ $logs->lastItem() }} dari {{ $logs->total() }} log
        </div>
        <div class="flex items-center justify-center gap-1 flex-wrap">
            @if($logs->onFirstPage())
                <span class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-medium bg-stone-50 text-stone-300 border border-stone-200/70 cursor-not-allowed">«</span>
            @else
                <a href="{{ $logs->previousPageUrl() }}" class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-medium bg-white text-stone-700 border border-stone-200/70 hover:bg-stone-50 no-underline transition-colors">«</a>
            @endif

            @foreach($logs->getUrlRange(1, $logs->lastPage()) as $page => $url)
                @if($page == $logs->currentPage())
                    <span class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-semibold bg-stone-900 text-white border border-transparent">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-medium bg-white text-stone-700 border border-stone-200/70 hover:bg-stone-50 no-underline transition-colors">{{ $page }}</a>
                @endif
            @endforeach

            @if($logs->hasMorePages())
                <a href="{{ $logs->nextPageUrl() }}" class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-medium bg-white text-stone-700 border border-stone-200/70 hover:bg-stone-50 no-underline transition-colors">»</a>
            @else
                <span class="inline-flex items-center justify-center min-w-[40px] h-10 px-2 rounded-lg text-sm font-medium bg-stone-50 text-stone-300 border border-stone-200/70 cursor-not-allowed">»</span>
            @endif
        </div>
    </div>
    @endif
</div>
@endsection

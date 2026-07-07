{{-- Rincian harga item (gaya kartu) — per porsi: dasar di header pemanggil, lalu tambahan + total.
     Wajib: $item (dengan relasi menu & addons dimuat). --}}
@php
    $sizeDiff = 0;
    if ($item->size && $item->menu && $item->menu->sizes) {
        foreach ($item->menu->sizes as $s) {
            if (($s['name'] ?? null) === $item->size) { $sizeDiff = (int) ($s['price_diff'] ?? 0); break; }
        }
    }
    $perItem = (int) round($item->subtotal / max(1, $item->quantity));
    $hasAddition = $sizeDiff > 0 || $item->addons->count();
@endphp
@if($hasAddition || $item->quantity > 1)
<div class="mt-1.5 space-y-0.5 text-xs text-stone-500">
    @if($sizeDiff > 0)
    <div class="flex justify-between gap-2"><span>Ukuran {{ $item->size }}</span><span class="tabular-nums">+Rp {{ number_format($sizeDiff, 0, ',', '.') }}</span></div>
    @endif
    @foreach($item->addons as $addon)
    <div class="flex justify-between gap-2"><span>+ {{ $addon->name }}</span><span class="tabular-nums">+Rp {{ number_format($addon->price, 0, ',', '.') }}</span></div>
    @endforeach
    @if($item->quantity > 1)
        @if($hasAddition)
        <div class="flex justify-between gap-2 text-stone-600"><span>Subtotal /porsi</span><span class="tabular-nums">Rp {{ number_format($perItem, 0, ',', '.') }}</span></div>
        @endif
        <div class="flex justify-between gap-2 pt-1 mt-0.5 border-t border-stone-200 text-stone-700 font-medium"><span>Total (× {{ $item->quantity }})</span><span class="tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span></div>
    @else
        <div class="flex justify-between gap-2 pt-1 mt-0.5 border-t border-stone-200 text-stone-700 font-medium"><span>Total</span><span class="tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span></div>
    @endif
</div>
@endif

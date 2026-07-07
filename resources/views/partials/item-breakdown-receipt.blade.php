{{-- Rincian harga item (gaya struk/mono) — dasar di header pemanggil, lalu tambahan + total.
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
<div class="pl-7 text-[10px] text-stone-600 mt-0.5">
    @if($sizeDiff > 0)
    <div class="flex justify-between"><span>Ukuran {{ $item->size }}</span><span>+Rp{{ number_format($sizeDiff, 0, ',', '.') }}</span></div>
    @endif
    @foreach($item->addons as $addon)
    <div class="flex justify-between"><span>+ {{ $addon->name }}</span><span>+Rp{{ number_format($addon->price, 0, ',', '.') }}</span></div>
    @endforeach
    @if($item->quantity > 1)
        @if($hasAddition)
        <div class="flex justify-between"><span>Subtotal /porsi</span><span>Rp{{ number_format($perItem, 0, ',', '.') }}</span></div>
        @endif
        <div class="flex justify-between font-bold text-stone-900 border-t border-dotted border-stone-300 mt-0.5 pt-0.5"><span>Total ×{{ $item->quantity }}</span><span>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span></div>
    @else
        <div class="flex justify-between font-bold text-stone-900 border-t border-dotted border-stone-300 mt-0.5 pt-0.5"><span>Total</span><span>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span></div>
    @endif
</div>
@endif

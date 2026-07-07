<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = ['order_id', 'menu_id', 'item_name', 'quantity', 'price', 'sugar_level', 'temperature', 'size', 'item_notes', 'is_done', 'is_served'];

    protected $casts = [
        'price' => 'decimal:2',
        'is_done' => 'boolean',
        'is_served' => 'boolean',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function addons()
    {
        return $this->hasMany(OrderItemAddon::class);
    }

    public function getSubtotalAttribute(): float
    {
        $addonTotal = $this->addons->sum(fn($a) => $a->price);
        return ($this->price + $addonTotal) * $this->quantity;
    }

    public function getStationAttribute(): string
    {
        return match ($this->menu?->menuCategory?->type) {
            'drinks' => 'bar',
            default  => 'kitchen',
        };
    }

    public function scopeForStation(Builder $query, ?string $station): Builder
    {
        if (!$station || $station === 'all') return $query;

        return $query->whereHas('menu.menuCategory', function ($q) use ($station) {
            if ($station === 'bar') {
                $q->where('type', 'drinks');
            } else {
                $q->whereIn('type', ['food'])->orWhereNull('type');
            }
        });
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'description', 'price', 'cost', 'category', 'menu_category_id', 'image', 'is_available',
        'has_sugar_options', 'has_temperature_options', 'has_size_options', 'flavors', 'sizes',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'has_sugar_options' => 'boolean',
        'has_temperature_options' => 'boolean',
        'has_size_options' => 'boolean',
        'flavors' => 'array',
        'sizes' => 'array',
        'price' => 'decimal:2',
        'cost' => 'decimal:2',
    ];

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function addons()
    {
        return $this->belongsToMany(AddOn::class, 'menu_addon', 'menu_id', 'add_on_id')
            ->where('is_available', true);
    }

    public function allAddons()
    {
        return $this->belongsToMany(AddOn::class, 'menu_addon', 'menu_id', 'add_on_id');
    }

    public function menuCategory()
    {
        return $this->belongsTo(MenuCategory::class);
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }
}

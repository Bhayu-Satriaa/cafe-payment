<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'station', 'phone', 'is_active', 'restaurant_name', 'cafe_logo', 'cafe_address', 'cafe_wifi', 'notification_tone', 'theme_color', 'landing_tagline', 'landing_heading', 'landing_description', 'landing_subline', 'landing_quote', 'qr_theme', 'qr_size', 'timezone', 'open_time', 'close_time', 'qris_timeout', 'cash_timeout', 'owner_id', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function cashiers()
    {
        return $this->hasMany(User::class, 'owner_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isCashier(): bool
    {
        return $this->role === 'cashier';
    }

    public function isKitchen(): bool
    {
        return $this->role === 'kitchen';
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'superadmin' => 'Super Admin',
            'owner' => 'Owner',
            'cashier' => 'Kasir',
            'kitchen' => 'Dapur',
            default => ucfirst($this->role),
        };
    }

    public function canHandleStation(string $target): bool
    {
        if ($this->role !== 'kitchen') return true;
        return in_array($this->station, ['all', null], true) || $this->station === $target;
    }

    public function getStationLabelAttribute(): string
    {
        return match($this->station) {
            'bar' => 'Bar (Minuman)',
            'kitchen' => 'Dapur (Makanan)',
            default => 'Semua Stasiun',
        };
    }
}

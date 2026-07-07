<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['table_id', 'user_id', 'is_takeaway', 'order_number', 'status', 'payment_method', 'payment_status', 'total', 'unique_code', 'payment_expires_at', 'notes', 'customer_name', 'customer_phone'];

    protected $casts = [
        'total' => 'decimal:2',
        'unique_code' => 'integer',
        'is_takeaway' => 'boolean',
        'payment_expires_at' => 'datetime',
    ];

    public function getTableCodeAttribute(): string
    {
        if ($this->is_takeaway) return 'TAKEAWAY';
        // $this->table is a protected Model property (table name), use getAttribute() to hit the relationship
        return $this->getAttribute('table')?->code ?? '-';
    }

    public function getMenuUrlAttribute(): string
    {
        return $this->is_takeaway ? route('menu.takeaway') : route('menu.index', $this->table_code);
    }

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function generateOrderNumber(string $prefix = 'ORD'): string
    {
        $date = now()->format('dmy');
        $random = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $number = $prefix . '-' . $date . '-' . $random;

        while (static::where('order_number', $number)->exists()) {
            $random = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            $number = $prefix . '-' . $date . '-' . $random;
        }

        return $number;
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    public function isFullyDone(): bool
    {
        return $this->items()->where('is_done', false)->doesntExist();
    }

    public static function generateQrisUniqueCode(): int
    {
        return DB::transaction(function () {
            // Kode unik hanya perlu unik selama order MENUNGGU pencocokan pembayaran.
            // Setelah pembayaran diverifikasi (paid), kodenya bebas dipakai lagi —
            // jadi yang dihitung hanya order QRIS yang masih unpaid/awaiting_verification.
            $used = static::whereIn('payment_status', ['unpaid', 'awaiting_verification'])
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->where('unique_code', '>', 0)
                ->lockForUpdate()
                ->pluck('unique_code')
                ->all();
            $used = array_flip($used);

            // Fee QRIS wajib di range 100–200. Pilih acak dari kode yang masih
            // tersedia di range itu.
            $available = [];
            for ($c = 100; $c <= 200; $c++) {
                if (!isset($used[$c])) $available[] = $c;
            }
            if (!empty($available)) {
                return $available[array_rand($available)];
            }

            // Kasus ekstrem (>101 order menunggu bayar bersamaan): range habis.
            // Terima kemungkinan duplikat daripada loop tak berujung — tetap di range fee.
            return rand(100, 200);
        });
    }
}

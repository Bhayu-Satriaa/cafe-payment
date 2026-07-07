<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformInvoice extends Model
{
    protected $fillable = [
        'owner_id', 'period_month', 'amount', 'status',
        'paid_at', 'verified_at', 'verified_by',
    ];

    protected $casts = [
        'amount'      => 'decimal:0',
        'paid_at'     => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function periodLabel(): string
    {
        [$year, $month] = explode('-', $this->period_month);
        $names = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return ($names[(int)$month] ?? $month) . ' ' . $year;
    }
}

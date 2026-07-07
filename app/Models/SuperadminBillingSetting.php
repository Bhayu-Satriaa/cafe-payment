<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuperadminBillingSetting extends Model
{
    protected $fillable = ['qris_image_path', 'qris_payload', 'merchant_name', 'instructions'];

    public static function current(): ?self
    {
        return static::first();
    }
}

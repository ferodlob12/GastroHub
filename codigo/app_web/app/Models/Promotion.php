<?php
// backend/app/Models/Promotion.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $table = 'promotion';
    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'name',
        'coupon_code',
        'discount_type',
        'discount_value',
        'starts_at',
        'ends_at',
        'max_uses',
        'current_uses',
        'is_active',
    ];
}

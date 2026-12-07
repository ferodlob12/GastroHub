<?php
// backend/app/Models/GiftCard.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiftCard extends Model
{
    protected $table = 'gift_card';
    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'code',
        'initial_balance',
        'current_balance',
        'expires_at',
        'is_active',
    ];
}

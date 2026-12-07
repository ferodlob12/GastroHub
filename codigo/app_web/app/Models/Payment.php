<?php
// backend/app/Models/Payment.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'payment';
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'gift_card_id',
        'payment_method',
        'amount',
        'payment_status',
        'external_reference',
        'paid_at',
    ];
}

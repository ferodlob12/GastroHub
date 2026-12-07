<?php
// backend/app/Models/CustomerOrder.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CustomerOrder extends Model
{
    protected $table = 'customer_order';

    protected $fillable = [
        'business_id',
        'customer_id',
        'employee_id',
        'dining_table_id',
        'promotion_id',
        'source_channel',
        'delivery_type',
        'status',
        'delivery_address',
        'delivery_lat',
        'delivery_lng',
        'subtotal',
        'discount_amount',
        'total_amount',
        'notes',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class, 'order_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'order_id');
    }
}

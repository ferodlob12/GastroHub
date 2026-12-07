<?php
// backend/app/Models/RouteStop.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteStop extends Model
{
    protected $table = 'route_stop';
    public $timestamps = false;

    protected $fillable = [
        'route_id',
        'order_id',
        'stop_order',
        'estimated_km',
        'estimated_arrival',
        'delivered_at',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class, 'order_id');
    }
}

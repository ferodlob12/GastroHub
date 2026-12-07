<?php
// backend/app/Models/DeliveryRoute.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryRoute extends Model
{
    protected $table = 'delivery_route';
    public $timestamps = false;

    protected $fillable = [
        'driver_employee_id',
        'route_status',
        'total_km',
        'started_at',
        'completed_at',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'driver_employee_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(RouteStop::class, 'route_id')->orderBy('stop_order');
    }
}

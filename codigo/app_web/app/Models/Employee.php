<?php
// app_web/app/Models/Employee.php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Employee extends Authenticatable
{
    protected $table = 'employee';
    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'station_id',
        'full_name',
        'email',
        'password_hash',
        'role',
        'commission_per_km',
        'is_active',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'commission_per_km' => 'float',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id');
    }
}

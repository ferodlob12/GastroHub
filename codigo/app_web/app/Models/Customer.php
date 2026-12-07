<?php
// app_web/app/Models/Customer.php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Customer extends Authenticatable
{
    protected $table = 'customer';
    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'full_name',
        'email',
        'password_hash',
        'phone',
        'delivery_address',
        'latitude',
        'longitude',
        'is_active',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}

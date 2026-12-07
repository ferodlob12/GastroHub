<?php
// backend/app/Models/Business.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Business extends Model
{
    protected $table = 'business';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'slug',
        'tax_id',
        'address',
        'phone',
        'latitude',
        'longitude',
        'subscription_plan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function stations(): HasMany
    {
        return $this->hasMany(Station::class, 'business_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'business_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'business_id');
    }

    public function diningTables(): HasMany
    {
        return $this->hasMany(DiningTable::class, 'business_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'business_id');
    }
}

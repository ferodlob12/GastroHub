<?php
// backend/app/Models/Station.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Station extends Model
{
    protected $table = 'station';
    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'name',
        'target_prep_minutes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'target_prep_minutes' => 'integer',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'station_id');
    }
}

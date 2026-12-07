<?php
// backend/app/Models/Ingredient.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Ingredient extends Model
{
    protected $table = 'ingredient';
    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'name',
        'kcal_per_100g',
    ];

    protected $casts = [
        'kcal_per_100g' => 'float',
    ];

    public function allergens(): BelongsToMany
    {
        return $this->belongsToMany(Allergen::class, 'ingredient_allergen', 'ingredient_id', 'allergen_id');
    }
}

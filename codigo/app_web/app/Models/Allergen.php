<?php
// backend/app/Models/Allergen.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Allergen extends Model
{
    protected $table = 'allergen';
    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
        'icon_name',
    ];
}

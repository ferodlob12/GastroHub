<?php
// backend/app/Models/Review.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $table = 'review';
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'rating',
        'comment',
    ];
}

<?php
// backend/app/Models/DiningTable.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiningTable extends Model
{
    protected $table = 'dining_table';
    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'table_number',
        'capacity',
        'qr_token',
        'is_active',
    ];
}

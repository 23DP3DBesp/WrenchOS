<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'car',
        'plate',
        'customer',
        'description',
        'status',
        'price',
    ];
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderActivity extends Model
{
    protected $fillable = ['order_id', 'order_number', 'user_id', 'actor', 'event', 'car', 'plate', 'from_status', 'to_status'];
}

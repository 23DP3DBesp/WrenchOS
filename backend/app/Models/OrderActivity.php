<?php

namespace App\Models;

use App\Models\Concerns\BelongsToService;
use Illuminate\Database\Eloquent\Model;

class OrderActivity extends Model
{
    use BelongsToService;

    protected $fillable = ['order_id', 'order_number', 'user_id', 'actor', 'event', 'car', 'plate', 'from_status', 'to_status'];
}

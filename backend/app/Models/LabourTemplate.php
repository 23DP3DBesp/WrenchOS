<?php

namespace App\Models;

use App\Models\Concerns\BelongsToService;
use Illuminate\Database\Eloquent\Model;

class LabourTemplate extends Model
{
    use BelongsToService;

    protected $fillable = ['name', 'customer_price', 'note'];

    protected function casts(): array
    {
        return ['customer_price' => 'decimal:2'];
    }
}

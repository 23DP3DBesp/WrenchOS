<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderLabour extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'customer_price', 'note', 'warranty_days'];

    protected function casts(): array
    {
        return ['order_id' => 'integer', 'customer_price' => 'decimal:2', 'warranty_days' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}

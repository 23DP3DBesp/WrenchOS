<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPart extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'part_number', 'note', 'purchase_price', 'customer_price', 'warranty_days'];

    protected $appends = ['margin'];

    protected function casts(): array
    {
        return ['order_id' => 'integer', 'purchase_price' => 'decimal:2', 'customer_price' => 'decimal:2', 'warranty_days' => 'integer'];
    }

    protected function margin(): Attribute
    {
        return Attribute::get(function (): string {
            $cents = (int) str_replace('.', '', $this->customer_price) - (int) str_replace('.', '', $this->purchase_price);

            return sprintf('%s%d.%02d', $cents < 0 ? '-' : '', intdiv(abs($cents), 100), abs($cents) % 100);
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}

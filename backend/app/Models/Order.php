<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'vehicle_id',
        'client_id',
        'mileage',
        'car',
        'plate',
        'customer',
        'description',
        'status',
        'price',
    ];

    protected function casts(): array
    {
        return ['vehicle_id' => 'integer', 'client_id' => 'integer', 'mileage' => 'integer'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = ['Waiting', 'In Progress', 'Waiting for Parts', 'Ready', 'Completed', 'Cancelled'];

    public function changeStatus(string $status): void
    {
        if ($status !== $this->status) {
            $this->completed_at = $status === 'Completed' ? now() : null;
        }
        $this->status = $status;
    }

    protected $fillable = [
        'vehicle_id',
        'client_id',
        'mileage',
        'car',
        'plate',
        'customer',
        'description',
        'customer_request',
        'status',
        'price',
    ];

    protected function casts(): array
    {
        return ['vehicle_id' => 'integer', 'client_id' => 'integer', 'mileage' => 'integer', 'completed_at' => 'datetime'];
    }

    public function labours(): HasMany
    {
        return $this->hasMany(OrderLabour::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(OrderPart::class);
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

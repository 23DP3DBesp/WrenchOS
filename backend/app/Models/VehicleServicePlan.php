<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleServicePlan extends Model
{
    protected $fillable = ['service_id', 'vehicle_id', 'deferred_recommendation', 'next_service_date', 'next_service_mileage', 'next_service_note'];

    protected function casts(): array
    {
        return ['service_id' => 'integer', 'vehicle_id' => 'integer', 'next_service_date' => 'date', 'next_service_mileage' => 'integer'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}

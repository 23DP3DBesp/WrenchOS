<?php

namespace App\Models;

use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    protected $fillable = ['client_id', 'make', 'model', 'year', 'plate', 'vin', 'mileage', 'fuel'];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    protected function casts(): array
    {
        return ['client_id' => 'integer', 'year' => 'integer', 'mileage' => 'integer', 'customer_note_updated_at' => 'datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_vehicles')->withTimestamps();
    }

    public function servicePlan(): HasOne
    {
        return $this->hasOne(VehicleServicePlan::class);
    }

    protected static function booted(): void
    {
        static::addGlobalScope('service', function (Builder $builder): void {
            $serviceId = request()->attributes->get('service_id');
            if ($serviceId === null && auth()->user()?->client_id !== null) {
                return;
            }

            if ($serviceId === null) {
                $defaultService = Service::defaultForLegacyWorkspaceOrNull();
                if ($defaultService === null) {
                    $builder->whereRaw('1 = 0');

                    return;
                }
                $serviceId = $defaultService->id;
            }
            $builder->whereHas('services', fn ($services) => $services->whereKey($serviceId));
        });

        static::created(function (Vehicle $vehicle): void {
            $serviceId = request()->attributes->get('service_id') ?? Service::defaultForLegacyWorkspaceOrNull()?->id;
            if ($serviceId !== null) {
                $vehicle->services()->syncWithoutDetaching([$serviceId]);
            }
        });
    }
}

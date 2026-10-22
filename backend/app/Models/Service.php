<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

class Service extends Model
{
    public const APPROVAL_STATUSES = ['pending', 'approved', 'rejected'];

    public const OPERATIONAL_STATUSES = ['active', 'suspended'];

    /** @use HasFactory<ServiceFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'country_code',
        'address',
        'registration_number',
        'contact_email',
        'contact_phone',
        'approval_status',
        'operational_status',
    ];

    public function memberships(): HasMany
    {
        return $this->hasMany(ServiceMembership::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function labourTemplates(): HasMany
    {
        return $this->hasMany(LabourTemplate::class);
    }

    public function vehicles(): BelongsToMany
    {
        return $this->belongsToMany(Vehicle::class, 'service_vehicles')->withTimestamps();
    }

    public static function defaultForLegacyWorkspace(): self
    {
        return static::defaultForLegacyWorkspaceOrNull()
            ?? throw new LogicException('No active service is configured. Create a service first.');
    }

    public static function defaultForLegacyWorkspaceOrNull(): ?self
    {
        $services = static::query()->orderBy('id')->limit(2)->get();

        if ($services->count() > 1) {
            throw new LogicException('An explicit service context is required when the platform has multiple active services.');
        }

        return $services->first();
    }
}

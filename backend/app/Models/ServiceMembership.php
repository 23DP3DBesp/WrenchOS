<?php

namespace App\Models;

use Database\Factories\ServiceMembershipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceMembership extends Model
{
    public const ROLES = ['service_admin', 'employee'];

    public const STATUSES = ['active', 'invited', 'suspended', 'revoked'];

    /** @use HasFactory<ServiceMembershipFactory> */
    use HasFactory;

    protected $fillable = ['service_id', 'user_id', 'role', 'status', 'joined_at'];

    protected function casts(): array
    {
        return ['service_id' => 'integer', 'user_id' => 'integer', 'joined_at' => 'datetime'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

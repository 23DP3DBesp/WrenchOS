<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailBehavior;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes', 'mfa_enabled_at'])]
class User extends Authenticatable implements MustVerifyEmailContract
{
    protected $attributes = ['is_active' => true];

    public const ROLES = ['User', 'Admin', 'Mechanic'];

    public const SYSTEM_ROLE_PLATFORM_CREATOR = 'platform_creator';

    /** @use HasFactory<UserFactory> */
    use HasFactory, MustVerifyEmailBehavior, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function serviceMemberships(): HasMany
    {
        return $this->hasMany(ServiceMembership::class);
    }

    public function isPlatformCreator(): bool
    {
        return $this->system_role === self::SYSTEM_ROLE_PLATFORM_CREATOR;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'client_id' => 'integer',
            'is_active' => 'boolean',
            'mfa_secret' => 'encrypted',
            'mfa_enabled_at' => 'datetime',
            'mfa_recovery_codes' => 'encrypted:array',
        ];
    }
}

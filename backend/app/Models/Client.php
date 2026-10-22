<?php

namespace App\Models;

use App\Models\Concerns\BelongsToService;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Client extends Model
{
    use BelongsToService;

    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    protected $fillable = ['name', 'phone', 'email'];

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}

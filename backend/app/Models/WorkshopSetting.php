<?php

namespace App\Models;

use App\Models\Concerns\BelongsToService;
use Illuminate\Database\Eloquent\Model;

class WorkshopSetting extends Model
{
    use BelongsToService;

    protected $fillable = ['name', 'email', 'phone', 'address', 'timezone', 'opening_hours'];

    protected $hidden = ['schedule_version'];

    public static function current(): self
    {
        return static::query()->firstOrFail();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkshopSetting extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'address', 'timezone', 'opening_hours'];

    protected $hidden = ['schedule_version'];

    public static function current(): self
    {
        return static::findOrFail(1);
    }
}

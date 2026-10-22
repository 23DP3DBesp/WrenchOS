<?php

namespace App\Models;

use App\Models\Concerns\BelongsToService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    use BelongsToService;

    public const STATUSES = ['Scheduled', 'Confirmed', 'Accepted', 'Completed', 'Cancelled'];

    protected $fillable = ['vehicle_id', 'title', 'customer', 'phone', 'bay', 'starts_at', 'ends_at', 'status', 'notes'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'version' => 'integer'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}

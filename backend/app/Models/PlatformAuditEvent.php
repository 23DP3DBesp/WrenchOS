<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformAuditEvent extends Model
{
    protected $fillable = ['actor_id', 'action', 'target_type', 'target_id', 'request_id', 'ip_address', 'details'];

    protected function casts(): array
    {
        return ['actor_id' => 'integer', 'target_id' => 'integer', 'details' => 'array'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

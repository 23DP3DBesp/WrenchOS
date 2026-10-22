<?php

namespace App\Support;

use App\Models\PlatformAuditEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlatformAuditLogger
{
    /** @param array<string, mixed> $details */
    public function record(Request $request, string $action, ?Model $target = null, array $details = []): PlatformAuditEvent
    {
        return PlatformAuditEvent::query()->create([
            'actor_id' => $request->user()?->id,
            'action' => $action,
            'target_type' => $target === null ? null : class_basename($target),
            'target_id' => $target?->getKey(),
            'request_id' => (string) Str::uuid(),
            'ip_address' => $request->ip(),
            'details' => $details,
        ]);
    }
}

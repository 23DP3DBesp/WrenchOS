<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireServiceAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_active
            && $request->attributes->get('service_membership')?->role === 'service_admin', 403);

        return $next($request);
    }
}

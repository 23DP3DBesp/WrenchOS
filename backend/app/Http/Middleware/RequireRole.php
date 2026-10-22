<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $membership = $request->attributes->get('service_membership');
        $role = match ($membership?->role) {
            'service_admin' => 'Admin',
            'employee' => 'Mechanic',
            default => $user?->client_id !== null && in_array('User', $roles, true) ? 'User' : $user?->role,
        };

        $creatorInServiceWorkspace = $user?->isPlatformCreator()
            && $membership?->role === 'service_admin'
            && in_array('Admin', $roles, true);

        abort_unless($user && $user->is_active && $user->hasVerifiedEmail() && ($user->system_role === null || $creatorInServiceWorkspace) && in_array($role, $roles, true), 403);

        return $next($request);
    }
}

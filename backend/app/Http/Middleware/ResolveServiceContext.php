<?php

namespace App\Http\Middleware;

use App\Models\Service;
use App\Models\ServiceMembership;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveServiceContext
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // The platform creator can enter any selected service as its administrator
        // without creating a real membership or weakening the normal membership checks.
        if ($user?->isPlatformCreator()) {
            abort_unless($user->is_active, 403);
            $requestedServiceId = $request->header('X-Service-Id');
            abort_unless(is_string($requestedServiceId) && ctype_digit($requestedServiceId), 403, 'Choose a service workspace first.');

            $service = Service::withTrashed()->findOrFail((int) $requestedServiceId);
            $membership = new ServiceMembership([
                'service_id' => $service->id,
                'user_id' => $user->id,
                'role' => 'service_admin',
                'status' => 'active',
            ]);
            $membership->setRelation('service', $service);

            $request->attributes->set('service_id', $service->id);
            $request->attributes->set('service', $service);
            $request->attributes->set('service_membership', $membership);

            return $next($request);
        }

        if ($user?->role === 'User' && ! $user->serviceMemberships()->where('status', 'active')->exists()) {
            return $next($request);
        }

        $memberships = ServiceMembership::query()
            ->where('user_id', $user?->id)
            ->where('status', 'active')
            ->whereHas('service', fn ($services) => $services
                ->where('approval_status', 'approved')
                ->where('operational_status', 'active'))
            ->with('service')
            ->orderBy('service_id');

        $requestedServiceId = $request->header('X-Service-Id');
        if ($requestedServiceId !== null) {
            abort_unless(ctype_digit($requestedServiceId), 404);
            $membership = (clone $memberships)->where('service_id', (int) $requestedServiceId)->first();
            abort_unless($membership, 404);
        } else {
            $availableMemberships = $memberships->limit(2)->get();
            abort_if($availableMemberships->count() > 1, 409, 'Choose a service workspace using the X-Service-Id header.');
            $membership = $availableMemberships->first();
            abort_unless($membership, 403, 'No active service membership is available.');
        }

        $request->attributes->set('service_id', $membership->service_id);
        $request->attributes->set('service', $membership->service);
        $request->attributes->set('service_membership', $membership);

        return $next($request);
    }
}

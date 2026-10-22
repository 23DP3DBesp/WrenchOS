<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceMembership;
use App\Models\User;
use App\Support\PlatformAuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlatformOverviewController extends Controller
{
    public function __invoke(Request $request, PlatformAuditLogger $audit): JsonResponse
    {
        $audit->record($request, 'platform.overview.viewed');

        return response()->json([
            'services' => [
                'total' => Service::query()->count(),
                'pending' => Service::query()->where('approval_status', 'pending')->count(),
                'approved' => Service::query()->where('approval_status', 'approved')->count(),
                'suspended' => Service::query()->where('operational_status', 'suspended')->count(),
                'archived' => Service::withTrashed()->whereNotNull('deleted_at')->count(),
            ],
            'users' => User::query()->count(),
            'active_memberships' => ServiceMembership::query()->where('status', 'active')->count(),
            'orders' => DB::table('orders')->count(),
            'vehicles' => DB::table('vehicles')->count(),
            'clients' => DB::table('clients')->count(),
            'appointments' => DB::table('appointments')->count(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\WorkshopSetting;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $timezone = WorkshopSetting::current()->timezone;
        $start = CarbonImmutable::now($timezone)->startOfDay();
        $counts = Order::selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status');

        return response()->json([
            'orders' => Order::whereNotIn('status', ['Completed', 'Cancelled'])->latest('id')->limit(20)->get(),
            'attention' => Order::where('status', 'Waiting for Parts')->latest('id')->limit(4)->get(),
            'counts' => $counts,
            'cars_today' => Order::where('created_at', '>=', $start->utc())->where('created_at', '<', $start->addDay()->utc())->selectRaw('COUNT(DISTINCT UPPER(TRIM(plate))) as total')->value('total'),
        ]);
    }
}

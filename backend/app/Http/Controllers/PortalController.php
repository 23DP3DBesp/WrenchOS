<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $clientId = $request->user()->client_id;
        if (! $clientId) {
            return response()->json([]);
        }
        $cars = Vehicle::where('client_id', $clientId)->with(['orders' => fn ($query) => $query->where('client_id', $clientId)->orderByDesc('id')->with(['parts', 'labours'])])->orderBy('make')->get();

        return response()->json($cars->map(fn ($car) => [
            ...$car->only(['id', 'make', 'model', 'plate', 'vin', 'year', 'mileage']),
            'orders' => $car->orders->map(fn ($order) => [
                ...$order->only(['id', 'car', 'plate', 'mileage', 'status', 'customer_request', 'price', 'created_at', 'completed_at']),
                'parts' => $order->parts->map(fn ($part) => $part->only(['id', 'name', 'part_number', 'customer_price'])),
                'labours' => $order->labours->map(fn ($work) => $work->only(['id', 'name', 'customer_price'])),
            ]),
        ]));
    }
}

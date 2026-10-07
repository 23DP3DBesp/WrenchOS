<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\WorkshopSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:255'], 'page' => ['nullable', 'integer', 'min:1']]);
        $q = trim($data['q'] ?? '');

        return response()->json(Order::when($q !== '', function ($query) use ($q): void {
            $query->where(function ($query) use ($q): void {
                $query->where('car', 'like', '%'.$q.'%')->orWhere('plate', 'like', '%'.$q.'%')->orWhere('customer', 'like', '%'.$q.'%');
                if (ctype_digit($q)) {
                    $query->orWhere('id', (int) $q);
                }
            });
        })->latest('id')->paginate(20, ['id', 'car', 'plate', 'customer', 'status', 'price', 'created_at']));
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['client', 'vehicle', 'parts', 'labours', 'appointment:id,order_id,phone']);

        return response()->json([
            'workshop' => WorkshopSetting::current(),
            'order' => $order->only(['id', 'car', 'plate', 'customer', 'customer_request', 'mileage', 'status', 'price', 'pricing_mode', 'created_at', 'completed_at']),
            'contact' => $order->client?->only(['phone', 'email']) ?? ['phone' => $order->appointment?->phone],
            'vehicle' => $order->vehicle?->only(['vin', 'make', 'model', 'year']),
            'parts' => $order->parts->map(fn ($part) => $part->only(['id', 'name', 'part_number', 'customer_price'])),
            'labours' => $order->labours->map(fn ($labour) => $labour->only(['id', 'name', 'customer_price'])),
        ]);
    }
}

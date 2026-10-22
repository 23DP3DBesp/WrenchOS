<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Order;
use App\Models\Vehicle;
use App\Models\WorkshopSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AppointmentIntakeController extends Controller
{
    public function store(Request $request, Appointment $appointment): JsonResponse
    {
        $created = false;
        $order = DB::transaction(function () use ($request, $appointment, &$created): Order {
            WorkshopSetting::current()->increment('schedule_version');
            $current = Appointment::lockForUpdate()->findOrFail($appointment->id);
            if ($current->order_id) {
                return Order::findOrFail($current->order_id);
            }
            abort_unless(in_array($current->status, ['Scheduled', 'Confirmed'], true), 409, 'This appointment cannot be admitted.');
            $data = $request->validate([
                'version' => ['required', 'integer', 'min:1'],
                'vehicle_id' => ['nullable', 'integer', Rule::exists('service_vehicles', 'vehicle_id')->where('service_id', (int) $request->attributes->get('service_id'))],
                'car' => ['nullable', 'string', 'max:255'], 'plate' => ['nullable', 'string', 'max:20'],
            ]);
            abort_if($data['version'] !== $current->version, 409, 'This appointment has changed. Reload it before admission.');
            $vehicleId = $current->vehicle_id ?? ($data['vehicle_id'] ?? null);
            $vehicle = $vehicleId ? Vehicle::with('client')->findOrFail($vehicleId) : null;
            if (! $vehicle) {
                $request->validate(['car' => ['required', 'string', 'max:255'], 'plate' => ['required', 'string', 'max:20']]);
            }
            $order = new Order([
                'vehicle_id' => $vehicle?->id, 'client_id' => $vehicle?->client_id,
                'car' => $vehicle ? trim($vehicle->make.' '.$vehicle->model) : $data['car'],
                'plate' => $vehicle ? ($vehicle->plate ?? '') : mb_strtoupper(trim($data['plate'])),
                'customer' => $current->customer, 'customer_request' => $current->title,
                'description' => $current->notes, 'mileage' => $vehicle?->mileage,
                'price' => 0, 'status' => 'Waiting',
            ]);
            $order->pricing_mode = 'automatic';
            $order->created_by = $request->user()->id;
            $order->save();
            $current->order_id = $order->id;
            $current->vehicle_id = $vehicle?->id;
            $current->status = 'Accepted';
            $current->version++;
            $current->save();
            $created = true;

            return $order;
        }, 3);

        return response()->json($order, $created ? 201 : 200);
    }
}

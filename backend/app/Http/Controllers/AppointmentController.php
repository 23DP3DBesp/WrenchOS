<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\WorkshopSetting;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'page' => ['nullable', 'integer', 'min:1'], 'active' => ['nullable', 'boolean']]);
        $settings = WorkshopSetting::current();
        $start = CarbonImmutable::parse($data['date'], $settings->timezone)->startOfDay();

        return response()->json(Appointment::with('vehicle:id,make,model,plate')
            ->when($request->boolean('active'), fn ($query) => $query->whereIn('status', ['Scheduled', 'Confirmed']))
            ->where('starts_at', '<', $start->addDay()->utc())->where('ends_at', '>', $start->utc())
            ->orderBy('starts_at')->orderBy('id')->paginate(25));
    }

    public function show(Appointment $appointment): JsonResponse
    {
        return response()->json($appointment->load('vehicle.client'));
    }

    public function store(Request $request): JsonResponse
    {
        return $this->save($request);
    }

    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        return $this->save($request, $appointment);
    }

    private function save(Request $request, ?Appointment $appointment = null): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'customer' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'], 'bay' => ['required', 'string', 'max:64'],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('service_vehicles', 'vehicle_id')->where('service_id', (int) $request->attributes->get('service_id'))],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i:sP', 'after:starts_at'],
            'status' => ['required', Rule::in(Appointment::STATUSES)], 'notes' => ['nullable', 'string', 'max:2000'],
            'version' => $appointment ? ['required', 'integer', 'min:1'] : ['exclude'],
        ]);
        $data['starts_at'] = CarbonImmutable::parse($data['starts_at'])->utc();
        $data['ends_at'] = CarbonImmutable::parse($data['ends_at'])->utc();
        if ($data['starts_at']->diffInHours($data['ends_at']) > 24) {
            throw ValidationException::withMessages(['ends_at' => 'An appointment cannot exceed 24 hours.']);
        }
        $data['bay'] = mb_strtoupper(trim($data['bay']));
        $saved = DB::transaction(function () use ($appointment, $data): Appointment {
            WorkshopSetting::current()->increment('schedule_version');
            $current = $appointment ? Appointment::lockForUpdate()->findOrFail($appointment->id) : new Appointment;
            if ($appointment && $current->version !== $data['version']) {
                abort(409, 'This appointment has changed. Reload it before saving.');
            }
            if ($data['status'] !== 'Cancelled' && Appointment::where('bay', $data['bay'])->where('status', '!=', 'Cancelled')
                ->when($appointment, fn ($query) => $query->where('id', '!=', $appointment->id))
                ->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->exists()) {
                throw ValidationException::withMessages(['starts_at' => 'This bay is already booked for that time.']);
            }
            abort_if($current->order_id, 409, 'This appointment already has an order. Manage the repair in that order.');
            abort_if(! $current->order_id && $data['status'] === 'Accepted', 422, 'Use admission to accept an appointment.');
            $current->fill($data);
            $current->version = $appointment ? $current->version + 1 : 1;
            $current->save();

            return $current;
        }, 3);

        return response()->json($saved->load('vehicle:id,make,model,plate'), $appointment ? 200 : 201);
    }
}

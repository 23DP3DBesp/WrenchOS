<?php

namespace App\Http\Controllers;

use App\Models\WorkshopSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkshopSettingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(WorkshopSetting::current());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'], 'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['required', 'timezone', 'max:64'], 'opening_hours' => ['nullable', 'string', 'max:500'],
        ]);
        WorkshopSetting::current()->update($data);

        return $this->show();
    }
}

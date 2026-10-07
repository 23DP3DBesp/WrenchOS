<?php

namespace App\Http\Controllers;

use App\Models\OrderActivity;
use App\Models\WorkshopSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderActivityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);

        return response()->json([
            ...OrderActivity::latest('id')->paginate(10)->toArray(),
            'timezone' => WorkshopSetting::current()->timezone,
        ]);
    }
}

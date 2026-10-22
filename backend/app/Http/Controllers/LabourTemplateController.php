<?php

namespace App\Http\Controllers;

use App\Models\LabourTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class LabourTemplateController extends Controller
{
    public function index(): JsonResponse
    {
        $templates = LabourTemplate::orderBy('name')->get();
        if (request()->attributes->get('service_membership')?->role === 'employee') {
            $templates->each(fn (LabourTemplate $template) => $template->makeHidden(['customer_price']));
        }

        return response()->json($templates);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(LabourTemplate::create($this->validated($request)), 201);
    }

    public function update(Request $request, LabourTemplate $labourTemplate): JsonResponse
    {
        $labourTemplate->update($this->validated($request, $labourTemplate));

        return response()->json($labourTemplate->fresh());
    }

    public function destroy(LabourTemplate $labourTemplate): Response
    {
        $labourTemplate->delete();

        return response()->noContent();
    }

    private function validated(Request $request, ?LabourTemplate $template = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('labour_templates')->where('service_id', (int) $request->attributes->get('service_id'))->ignore($template)], 'customer_price' => ['nullable', 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'], 'note' => ['nullable', 'string', 'max:2000']]);
    }
}

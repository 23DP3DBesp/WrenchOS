<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OrderNoteController extends Controller
{
    public function index(Request $request, Order $order): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);

        return response()->json($order->notes()->orderByDesc('id')->paginate(20));
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $note = new OrderNote($data);
        $note->user_id = $request->user()->id;
        $note->author_name = $request->user()->name;
        $order->notes()->save($note);

        return response()->json($note->fresh(), 201);
    }

    public function destroy(Request $request, Order $order, OrderNote $note): Response
    {
        abort_unless($request->attributes->get('service_membership')?->role === 'service_admin' || $note->user_id === $request->user()->id, 403);
        $note->delete();

        return response()->noContent();
    }
}

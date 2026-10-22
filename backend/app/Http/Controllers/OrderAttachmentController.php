<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderAttachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderAttachmentController extends Controller
{
    private function limit(): int
    {
        $upload = ini_parse_quantity(ini_get('upload_max_filesize'));
        $post = ini_parse_quantity(ini_get('post_max_size'));

        return min(25 * 1024 * 1024, $upload > 0 ? $upload : PHP_INT_MAX, $post > 0 ? max(0, $post - 65536) : PHP_INT_MAX);
    }

    public function index(Request $request, Order $order): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);

        return response()->json(array_merge($order->attachments()->latest('id')->paginate(12)->toArray(), ['max_upload_bytes' => $this->limit()]));
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/webm', 'extensions:jpg,jpeg,png,webp,mp4,webm', 'max:'.intdiv($this->limit(), 1024)], 'shared_with_client' => ['required', 'boolean']]);
        $file = $request->file('file');
        $path = $file->store('order-attachments', 'local');
        abort_unless($path, 503);
        try {
            $attachment = $order->attachments()->create(['user_id' => $request->user()->id, 'author_name' => $request->user()->name, 'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'mime_type' => $file->getMimeType(), 'size' => $file->getSize(), 'path' => $path, 'shared_with_client' => $request->boolean('shared_with_client')]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return response()->json($attachment, 201);
    }

    public function update(Request $request, Order $order, OrderAttachment $attachment): JsonResponse
    {
        abort_unless($request->attributes->get('service_membership')?->role === 'service_admin' || $attachment->user_id === $request->user()->id, 403);
        $attachment->update($request->validate(['shared_with_client' => ['required', 'boolean']]));

        return response()->json($attachment);
    }

    public function file(Request $request, Order $order, OrderAttachment $attachment): BinaryFileResponse
    {
        if ($request->attributes->get('service_membership') === null) {
            $clientId = $request->user()->client_id;
            abort_unless($clientId && $attachment->shared_with_client && $order->client_id === $clientId && $order->vehicle?->client_id === $clientId, 403);
        }
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return response()->file(Storage::disk('local')->path($attachment->path), ['Content-Type' => $attachment->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Content-Disposition' => 'inline']);
    }

    public function destroy(Request $request, Order $order, OrderAttachment $attachment): Response
    {
        abort_unless($request->attributes->get('service_membership')?->role === 'service_admin' || $attachment->user_id === $request->user()->id, 403);
        abort_unless(Storage::disk('local')->delete($attachment->path), 503);
        $attachment->delete();

        return response()->noContent();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ClientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = Client::query()->withCount('vehicles')->orderBy('name')->orderBy('id');
        $term = trim($validated['q'] ?? '');

        if ($term !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($term)).'%';
            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(phone) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('vehicles', fn (Builder $vehicles) => $vehicles->whereRaw("LOWER(REPLACE(REPLACE(plate, '-', ''), ' ', '')) LIKE ? ESCAPE '!'", [str_replace(['-', ' '], '', $pattern)]));
            });
        }

        return response()->json($query->paginate(20)->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $client = Client::create($this->validatedClient($request));

        return response()->json($client->fresh(), 201);
    }

    public function show(Client $client): JsonResponse
    {
        return response()->json($client->loadCount('vehicles'));
    }

    public function update(Request $request, Client $client): JsonResponse
    {
        $client->update($this->validatedClient($request));

        return response()->json($client->fresh());
    }

    public function destroy(Client $client): Response
    {
        abort_if($client->vehicles()->exists(), 409, 'This client has vehicles. Reassign or unlink them before deleting the client.');
        abort_if($client->orders()->exists(), 409, 'This client has orders and cannot be deleted.');
        $client->delete();

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validatedClient(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ]);
    }
}

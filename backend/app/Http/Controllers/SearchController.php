<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:255']]);
        $term = trim($validated['q'] ?? '');
        if ($term === '') {
            return response()->json(['vehicles' => [], 'clients' => [], 'orders' => [], 'has_more' => ['vehicles' => false, 'clients' => false, 'orders' => false]]);
        }
        $patterns = array_map(fn (string $word): string => '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($word)).'%', preg_split('/\s+/u', $term));
        $vehicles = Vehicle::query()->select(['id', 'make', 'model', 'plate', 'vin'])->orderBy('make')->orderBy('model')->orderBy('id');
        $clients = Client::query()->select(['id', 'name', 'phone', 'email'])->orderBy('name')->orderBy('id');
        $orders = Order::query()->select(['id', 'car', 'plate', 'customer', 'status'])->latest()->orderByDesc('id');
        foreach ($patterns as $pattern) {
            $vehicles->where(fn (Builder $query) => $this->matchColumns($query, ['make', 'model', 'plate', 'vin'], $pattern));
            $clients->where(function (Builder $query) use ($pattern): void {
                $this->matchColumns($query, ['name', 'phone', 'email'], $pattern);
                $query->orWhereHas('vehicles', fn (Builder $vehicles) => $vehicles->whereRaw("LOWER(REPLACE(REPLACE(plate, '-', ''), ' ', '')) LIKE ? ESCAPE '!'", [str_replace(['-', ' '], '', $pattern)]));
            });
        }
        $orders->where(function (Builder $query) use ($patterns, $term): void {
            $query->where(function (Builder $text) use ($patterns): void {
                foreach ($patterns as $pattern) {
                    $text->where(function (Builder $match) use ($pattern): void {
                        $this->matchColumns($match, ['car', 'plate', 'customer'], $pattern);
                        $match->orWhereHas('vehicle', fn (Builder $vehicle) => $vehicle->where(fn (Builder $fields) => $this->matchColumns($fields, ['make', 'model', 'plate', 'vin'], $pattern)))
                            ->orWhereHas('client', fn (Builder $client) => $client->where(fn (Builder $fields) => $this->matchColumns($fields, ['name', 'phone', 'email'], $pattern)));
                    });
                }
            });
            if (preg_match('/^#?[0-9]+$/D', $term)) {
                $query->orWhereKey(ltrim($term, '#'));
            }
        });
        $response = ['has_more' => []];
        foreach (['vehicles' => $vehicles, 'clients' => $clients, 'orders' => $orders] as $group => $query) {
            $results = $query->limit(6)->get();
            $response[$group] = $results->take(5)->values();
            $response['has_more'][$group] = $results->count() > 5;
        }

        return response()->json($response);
    }

    /** @param list<string> $columns */
    private function matchColumns(Builder $query, array $columns, string $pattern): void
    {
        foreach ($columns as $column) {
            if ($column === 'plate') {
                $query->orWhereRaw("LOWER(REPLACE(REPLACE(plate, '-', ''), ' ', '')) LIKE ? ESCAPE '!'", [str_replace(['-', ' '], '', $pattern)]);
            } else {
                $query->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '!'", [$pattern]);
            }
        }
    }
}

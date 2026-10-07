<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\WorkshopSetting;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private function period(Request $request): array
    {
        $data = $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'], 'page' => ['nullable', 'integer', 'min:1']]);
        $timezone = WorkshopSetting::current()->timezone;
        $from = CarbonImmutable::parse($data['from'], $timezone)->startOfDay();
        $until = CarbonImmutable::parse($data['to'], $timezone)->addDay()->startOfDay();
        if ($from->diffInDays($until) > 366) {
            throw ValidationException::withMessages(['to' => 'Choose a period of up to 366 days.']);
        }

        return [$from->utc(), $until->utc()];
    }

    private function completed(CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        return Order::where('status', 'Completed')->where('completed_at', '>=', $from)->where('completed_at', '<', $until);
    }

    public function index(Request $request): JsonResponse
    {
        [$from, $until] = $this->period($request);
        $completed = $this->completed($from, $until);
        $totals = ['orders' => 0, 'total' => 0, 'purchase' => 0];
        foreach ((clone $completed)->withSum('parts as purchase_total', 'purchase_price')->lazyById(200) as $order) {
            $totals['orders']++;
            $totals['total'] += (int) round((float) $order->price * 100);
            $totals['purchase'] += (int) round((float) $order->purchase_total * 100);
        }
        $statuses = Order::where('created_at', '>=', $from)->where('created_at', '<', $until)
            ->selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status');

        return response()->json([
            'timezone' => WorkshopSetting::current()->timezone,
            'summary' => ['completed' => $totals['orders'], 'total' => number_format($totals['total'] / 100, 2, '.', ''),
                'purchase' => number_format($totals['purchase'] / 100, 2, '.', ''),
                'contribution' => number_format(($totals['total'] - $totals['purchase']) / 100, 2, '.', '')],
            'statuses' => $statuses,
            'orders' => $completed->withSum('parts as purchase_total', 'purchase_price')->orderByDesc('completed_at')->orderByDesc('id')
                ->paginate(25, ['id', 'car', 'plate', 'customer', 'price', 'completed_at']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $until] = $this->period($request);
        $timezone = WorkshopSetting::current()->timezone;
        $query = $this->completed($from, $until)->withSum('parts as purchase_total', 'purchase_price');

        return response()->streamDownload(function () use ($query, $timezone): void {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Order', 'Completed ('.$timezone.')', 'Vehicle', 'Plate', 'Client', 'Order total EUR', 'Parts purchase EUR', 'Total less parts purchase EUR'], ';', '"', '');
            foreach ($query->lazyById(200) as $order) {
                $safe = static fn (string $value): string => preg_match('/^[\s]*[=+@\-]/u', $value) ? "'".$value : $value;
                fputcsv($file, [$order->id, $order->completed_at->timezone($timezone)->format('Y-m-d H:i'), $safe($order->car), $safe($order->plate), $safe($order->customer),
                    number_format((float) $order->price, 2, '.', ''), number_format((float) $order->purchase_total, 2, '.', ''),
                    number_format((float) $order->price - (float) $order->purchase_total, 2, '.', '')], ';', '"', '');
            }
            fclose($file);
        }, 'wrenchos-report-'.$request->input('from').'-'.$request->input('to').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}

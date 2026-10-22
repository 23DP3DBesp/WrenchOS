<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditEvent;
use App\Models\OrderActivity;
use App\Models\PlatformAuditEvent;
use App\Support\PlatformAuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlatformAuditController extends Controller
{
    public function export(Request $request, PlatformAuditLogger $audit): StreamedResponse
    {
        $audit->record($request, 'audit.exported');

        return response()->streamDownload(function (): void {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Created at (UTC)', 'Scope', 'Action', 'Actor', 'Target', 'Details'], ';', '"', '');
            $safe = static fn (?string $value): string => preg_match('/^[\s]*[=+@\-]/u', $value ?? '') ? "'".$value : (string) $value;
            $encodeDetails = static function (?array $details) use ($safe): string {
                $details ??= [];
                array_walk_recursive($details, function (&$value) use ($safe): void {
                    if (is_string($value)) {
                        $value = $safe($value);
                    }
                });

                return json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
            };

            PlatformAuditEvent::query()->with('actor:id,name,email')->orderBy('id')->lazyById(500)->each(function (PlatformAuditEvent $event) use ($file, $safe, $encodeDetails): void {
                fputcsv($file, [$event->created_at?->toISOString(), 'platform', $safe($event->action), $safe($event->actor?->name), $safe(($event->target_type ?? 'platform').' #'.($event->target_id ?? '')), $encodeDetails($event->details)], ';', '"', '');
            });

            AdminAuditEvent::withoutGlobalScope('service')->with(['actor:id,name,email', 'target:id,name,email'])->orderBy('id')->lazyById(500)->each(function (AdminAuditEvent $event) use ($file, $safe, $encodeDetails): void {
                fputcsv($file, [$event->created_at?->toISOString(), 'service_account', $safe($event->action), $safe($event->actor?->name), $safe($event->target?->email ?? 'account'), $encodeDetails($event->details)], ';', '"', '');
            });

            OrderActivity::withoutGlobalScope('service')->orderBy('id')->lazyById(500)->each(function (OrderActivity $event) use ($file, $safe): void {
                fputcsv($file, [$event->created_at?->toISOString(), 'work_order', $safe($event->event), $safe($event->actor), $safe('Order #'.$event->order_number.' · '.$event->car.' · '.$event->plate), $safe(($event->from_status ?? '—').' → '.($event->to_status ?? '—'))], ';', '"', '');
            });

            fclose($file);
        }, 'wrenchos-platform-audit.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function __invoke(Request $request, PlatformAuditLogger $audit): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $platform = PlatformAuditEvent::query()->with('actor:id,name,email')->latest('id');
        $admin = AdminAuditEvent::withoutGlobalScope('service')->with(['actor:id,name,email', 'target:id,name,email'])->latest('id');
        $work = OrderActivity::withoutGlobalScope('service')->latest('id');
        if (! empty($filters['q'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['q'])).'%';
            $platform->where(fn (Builder $events) => $events->whereRaw("LOWER(action) LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("LOWER(COALESCE(target_type, '')) LIKE ? ESCAPE '!'", [$term]));
            $admin->where(fn (Builder $events) => $events->whereRaw("LOWER(action) LIKE ? ESCAPE '!'", [$term]));
            $work->where(fn (Builder $events) => $events->whereRaw("LOWER(event) LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("LOWER(actor) LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw('CAST(order_number AS TEXT) LIKE ?', [$term]));
        }

        $audit->record($request, 'audit.viewed');

        return response()->json([
            'platform' => $platform->paginate(20, ['*'], 'platform_page')->withQueryString(),
            'accounts' => $admin->paginate(20, ['*'], 'accounts_page')->withQueryString(),
            'work_orders' => $work->paginate(20, ['*'], 'work_page')->withQueryString(),
        ]);
    }
}

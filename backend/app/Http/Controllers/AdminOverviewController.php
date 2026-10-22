<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditEvent;
use App\Models\Client;
use App\Models\Order;
use App\Models\OrderActivity;
use App\Models\Service;
use App\Models\ServiceMembership;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkshopSetting;
use Illuminate\Database\ConnectionException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminOverviewController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $serviceId = (int) request()->attributes->get('service_id');
        $settings = WorkshopSetting::current();
        $serviceUsers = $this->serviceUsers($serviceId);
        $migrationFiles = app(Migrator::class)->getMigrationFiles([database_path('migrations')]);
        $ran = app('migration.repository')->getRan();
        $pendingMigrations = count(array_diff(array_keys($migrationFiles), $ran));

        $todayStart = now($settings->timezone)->startOfDay()->utc();
        $todayEnd = $todayStart->copy()->addDay();

        return response()->json([
            'workshop' => $settings->only(['name', 'timezone']),
            'metrics' => [
                'users' => (clone $serviceUsers)->count(),
                'active_users' => $this->serviceUsers($serviceId, true)->count(),
                'suspended_users' => $this->serviceUsers($serviceId, false)->count(),
                'admins' => ServiceMembership::query()->where('service_id', $serviceId)->where('role', 'service_admin')->count(),
                'mechanics' => ServiceMembership::query()->where('service_id', $serviceId)->where('role', 'employee')->count(),
                'client_accounts' => (clone $serviceUsers)->where('role', 'User')->count(),
                'unlinked_client_accounts' => Service::query()->count() === 1 ? User::query()->where('role', 'User')->whereNull('client_id')->count() : 0,
                'unlinked_clients' => Client::query()->whereNotIn('id', User::query()->select('client_id')->whereNotNull('client_id'))->count(),
                'vehicles_without_owner' => Vehicle::query()->whereNull('client_id')->count(),
                'vehicles_with_customer_notes' => Vehicle::query()->whereNotNull('customer_note')->count(),
                'open_orders' => Order::query()->whereNotIn('status', ['Completed', 'Cancelled'])->count(),
                'stale_orders' => Order::query()->whereNotIn('status', ['Completed', 'Cancelled'])->where('updated_at', '<', now()->subDays(7))->count(),
                'today_appointments' => DB::table('appointments')->where('service_id', $serviceId)->where('starts_at', '>=', $todayStart)->where('starts_at', '<', $todayEnd)->whereNotIn('status', ['Cancelled', 'Completed'])->count(),
            ],
            'unlinked_accounts' => Service::query()->count() === 1 ? User::query()->where('role', 'User')->whereNull('client_id')->orderByDesc('id')->limit(5)->get(['id', 'name', 'email', 'created_at']) : [],
            'admin_activity' => AdminAuditEvent::query()->with(['actor:id,name', 'target:id,name'])->latest('id')->limit(12)->get(),
            'recent_activity' => OrderActivity::query()->latest('id')->limit(8)->get(['id', 'order_id', 'order_number', 'actor', 'event', 'car', 'plate', 'from_status', 'to_status', 'created_at']),
            'health' => [
                'database' => $this->databaseAvailable(),
                'private_storage_writable' => is_dir(storage_path('app/private')) && is_writable(storage_path('app/private')),
                'pending_migrations' => $pendingMigrations,
            ],
            'generated_at' => now($settings->timezone)->toIso8601String(),
        ]);
    }

    private function serviceUsers(int $serviceId, ?bool $active = null): Builder
    {
        return User::query()->where(function ($users) use ($serviceId, $active): void {
            $membershipStatuses = $active === null ? ['active', 'invited', 'suspended'] : ($active ? ['active'] : ['suspended']);
            $users->where(function ($staff) use ($serviceId, $membershipStatuses, $active): void {
                $staff->whereHas('serviceMemberships', fn ($memberships) => $memberships->where('service_id', $serviceId)->whereIn('status', $membershipStatuses));
                if ($active !== null) {
                    $staff->where('is_active', $active);
                }
            })->orWhere(function ($clients) use ($serviceId, $active): void {
                $clients->whereHas('client', fn ($client) => $client->where('service_id', $serviceId));
                if ($active !== null) {
                    $clients->where('is_active', $active);
                }
            });

            if (Service::query()->count() === 1) {
                $users->orWhere(function ($unlinked) use ($active): void {
                    $unlinked->where('role', 'User')->whereNull('client_id');
                    if ($active !== null) {
                        $unlinked->where('is_active', $active);
                    }
                });
            }
        });
    }

    private function databaseAvailable(): bool
    {
        try {
            DB::select('SELECT 1');

            return true;
        } catch (ConnectionException) {
            return false;
        }
    }
}

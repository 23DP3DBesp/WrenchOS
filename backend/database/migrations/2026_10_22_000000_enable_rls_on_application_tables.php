<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Supabase exposes the public schema through its Data API. WrenchOS uses
     * Laravel as its only application API, so direct Supabase API roles must
     * not be able to read or mutate application tables by default.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->applicationTables() as $table) {
            DB::statement(sprintf('ALTER TABLE public."%s" ENABLE ROW LEVEL SECURITY', $table));
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->applicationTables() as $table) {
            DB::statement(sprintf('ALTER TABLE public."%s" DISABLE ROW LEVEL SECURITY', $table));
        }
    }

    /** @return list<string> */
    private function applicationTables(): array
    {
        return [
            'users',
            'password_reset_tokens',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
            'personal_access_tokens',
            'clients',
            'vehicles',
            'orders',
            'order_parts',
            'order_labours',
            'order_notes',
            'order_attachments',
            'order_activities',
            'appointments',
            'workshop_settings',
            'labour_templates',
            'admin_audit_events',
            'services',
            'service_memberships',
            'service_vehicles',
            'platform_audit_events',
            'vehicle_service_plans',
        ];
    }
};

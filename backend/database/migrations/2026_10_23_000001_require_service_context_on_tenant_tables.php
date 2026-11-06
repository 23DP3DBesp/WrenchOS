<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'orders',
        'appointments',
        'labour_templates',
        'workshop_settings',
        'order_activities',
    ];

    public function up(): void
    {
        $missing = [];

        foreach ($this->tables as $table) {
            $count = DB::table($table)->whereNull('service_id')->count();
            if ($count > 0) {
                $missing[$table] = $count;
            }
        }

        if ($missing !== []) {
            $details = collect($missing)
                ->map(fn (int $count, string $table): string => $table.'='.$count)
                ->implode(', ');

            throw new RuntimeException(
                'Cannot require service_id while tenant data is incomplete: '.$details
            );
        }

        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->unsignedBigInteger('service_id')->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->unsignedBigInteger('service_id')->nullable()->change();
            });
        }
    }
};
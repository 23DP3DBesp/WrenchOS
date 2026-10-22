<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->char('country_code', 2)->default('LV');
            $table->string('address', 500)->nullable();
            $table->string('registration_number', 100)->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('approval_status', 16)->default('pending');
            $table->string('operational_status', 16)->default('active');
            $table->timestamps();
        });

        Schema::create('service_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 24);
            $table->string('status', 16)->default('active');
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['service_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        $settings = DB::table('workshop_settings')->orderBy('id')->first();
        $serviceId = DB::table('services')->insertGetId([
            'name' => $settings?->name ?: 'WrenchOS Service',
            'country_code' => 'LV',
            'approval_status' => 'approved',
            'operational_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $users = DB::table('users')->whereIn('role', ['Admin', 'Mechanic'])->get(['id', 'role', 'is_active']);
        foreach ($users as $user) {
            DB::table('service_memberships')->insert([
                'service_id' => $serviceId,
                'user_id' => $user->id,
                'role' => $user->role === 'Admin' ? 'service_admin' : 'employee',
                'status' => $user->is_active ? 'active' : 'suspended',
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (['clients', 'orders', 'appointments', 'labour_templates', 'workshop_settings', 'order_activities'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('service_id')->nullable()->constrained()->restrictOnDelete();
                $table->index('service_id');
            });

            DB::table($tableName)->whereNull('service_id')->update(['service_id' => $serviceId]);
        }

        Schema::table('admin_audit_events', function (Blueprint $table): void {
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->index('service_id');
        });
        DB::table('admin_audit_events')->update(['service_id' => $serviceId]);

        Schema::table('labour_templates', function (Blueprint $table): void {
            $table->dropUnique('labour_templates_name_unique');
            $table->unique(['service_id', 'name']);
        });

        Schema::table('workshop_settings', function (Blueprint $table): void {
            $table->unique('service_id');
        });

        Schema::create('service_vehicles', function (Blueprint $table): void {
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->primary(['service_id', 'vehicle_id']);
            $table->index('vehicle_id');
        });
        DB::table('vehicles')->orderBy('id')->chunkById(500, function ($vehicles) use ($serviceId): void {
            $timestamp = now();
            DB::table('service_vehicles')->insert($vehicles->map(fn ($vehicle): array => [
                'service_id' => $serviceId,
                'vehicle_id' => $vehicle->id,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->all());
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_vehicles');
        Schema::table('workshop_settings', function (Blueprint $table): void {
            $table->dropUnique(['service_id']);
        });
        Schema::table('labour_templates', function (Blueprint $table): void {
            $table->dropUnique(['service_id', 'name']);
            $table->unique('name');
        });
        Schema::table('admin_audit_events', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('service_id');
        });
        foreach (['clients', 'orders', 'appointments', 'labour_templates', 'workshop_settings', 'order_activities'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('service_id');
            });
        }
        Schema::dropIfExists('service_memberships');
        Schema::dropIfExists('services');
    }
};

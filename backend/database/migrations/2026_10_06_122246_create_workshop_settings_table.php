<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workshop_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('WrenchOS');
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('timezone', 64)->default('Europe/Riga');
            $table->string('opening_hours', 500)->nullable();
            $table->unsignedBigInteger('schedule_version')->default(0);
            $table->timestamps();
        });
        DB::table('workshop_settings')->insert(['id' => 1, 'name' => 'WrenchOS', 'timezone' => 'Europe/Riga', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_settings');
    }
};

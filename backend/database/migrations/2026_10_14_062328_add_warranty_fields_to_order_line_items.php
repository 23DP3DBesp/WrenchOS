<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_parts', function (Blueprint $table): void {
            $table->unsignedSmallInteger('warranty_days')->nullable();
        });
        Schema::table('order_labours', function (Blueprint $table): void {
            $table->unsignedSmallInteger('warranty_days')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_parts', function (Blueprint $table): void {
            $table->dropColumn('warranty_days');
        });
        Schema::table('order_labours', function (Blueprint $table): void {
            $table->dropColumn('warranty_days');
        });
    }
};

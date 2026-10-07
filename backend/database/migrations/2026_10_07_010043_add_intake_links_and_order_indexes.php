<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->unique()->constrained()->nullOnDelete();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('request_id')->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['status', 'created_at']);
            $table->index(['status', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_id');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['request_id']);
            $table->dropColumn('request_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['status', 'completed_at']);
        });
    }
};

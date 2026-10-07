<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('labour_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('customer_price', 8, 2)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
        foreach (['Oil change', 'Diagnostics', 'Brake service', 'Tyre change'] as $name) {
            DB::table('labour_templates')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('labour_templates');
    }
};

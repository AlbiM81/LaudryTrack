<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->decimal('quantity', 8, 2)->nullable();
            $table->string('unit', 30)->default('kg');
            $table->decimal('unit_price', 12, 2)->nullable();
            $table->unsignedSmallInteger('estimated_days')->nullable();
        });

        DB::table('orders')->update([
            'quantity' => DB::raw('weight_kg'),
            'unit_price' => DB::raw('price_per_kg'),
        ]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_id');
            $table->dropColumn(['quantity', 'unit', 'unit_price', 'estimated_days']);
        });
    }
};

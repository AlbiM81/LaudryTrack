<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['owner_id', 'created_at'], 'orders_owner_created_at_index');
            $table->index(
                ['owner_id', 'status', 'estimated_ready_at'],
                'orders_owner_status_estimate_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_owner_created_at_index');
            $table->dropIndex('orders_owner_status_estimate_index');
        });
    }
};

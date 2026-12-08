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
            $table->decimal('payment_amount', 14, 2)->default(0)->after('payment_status');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_name', 100);
            $table->decimal('quantity', 8, 2);
            $table->string('unit', 30);
            $table->decimal('unit_price', 12, 2);
            $table->unsignedSmallInteger('estimated_days')->nullable();
            $table->decimal('subtotal', 14, 2);
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['order_id', 'created_at']);
        });

        DB::table('orders')
            ->orderBy('id')
            ->chunkById(100, function ($orders): void {
                foreach ($orders as $order) {
                    DB::table('order_items')->insert([
                        'order_id' => $order->id,
                        'service_id' => $order->service_id,
                        'service_name' => $order->service_type,
                        'quantity' => $order->quantity ?? $order->weight_kg,
                        'unit' => $order->unit ?? 'kg',
                        'unit_price' => $order->unit_price ?? $order->price_per_kg,
                        'estimated_days' => $order->estimated_days,
                        'subtotal' => $order->total,
                        'created_at' => $order->created_at,
                        'updated_at' => $order->updated_at,
                    ]);

                    DB::table('order_status_histories')->insert([
                        'order_id' => $order->id,
                        'from_status' => null,
                        'to_status' => $order->status,
                        'changed_by' => null,
                        'created_at' => $order->created_at,
                        'updated_at' => $order->created_at,
                    ]);

                    if ($order->payment_status === 'lunas') {
                        DB::table('orders')->where('id', $order->id)->update([
                            'payment_amount' => $order->total,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('payment_amount');
        });
    }
};

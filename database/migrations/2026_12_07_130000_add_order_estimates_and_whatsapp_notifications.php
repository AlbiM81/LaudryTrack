<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('customer_phone', 20)->nullable();
            $table->boolean('customer_whatsapp_opt_in')->default(false);
            $table->date('estimated_ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
        });

        DB::table('orders')
            ->orderBy('id')
            ->select(['id', 'created_at', 'updated_at', 'estimated_days', 'status'])
            ->chunk(500, function ($orders): void {
                foreach ($orders as $order) {
                    $readyAt = null;
                    if ($order->estimated_days !== null && $order->created_at !== null) {
                        $readyAt = CarbonImmutable::parse($order->created_at, 'UTC')
                            ->setTimezone('Asia/Jakarta')
                            ->addDays((int) $order->estimated_days)
                            ->toDateString();
                    }

                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update([
                            'estimated_ready_at' => $readyAt,
                            'completed_at' => in_array($order->status, ['selesai', 'diambil'], true)
                                ? ($order->updated_at ?? $order->created_at)
                                : null,
                        ]);
                }
            });

        Schema::create('order_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('event', 20);
            $table->string('status', 20)->default('pending');
            $table->string('provider_message_id')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_notifications');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'customer_phone',
                'customer_whatsapp_opt_in',
                'estimated_ready_at',
                'completed_at',
            ]);
        });
    }
};

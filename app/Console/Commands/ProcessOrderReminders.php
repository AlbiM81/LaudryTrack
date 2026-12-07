<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderNotificationService;
use App\Services\WhatsAppCloudApi;
use Illuminate\Console\Command;

class ProcessOrderReminders extends Command
{
    protected $signature = 'orders:process-reminders';

    protected $description = 'Queue one-time WhatsApp alerts for overdue laundry orders';

    public function handle(OrderNotificationService $notifications, WhatsAppCloudApi $whatsApp): int
    {
        $today = now('Asia/Jakarta')->toDateString();
        $lateOrders = 0;

        Order::query()
            ->whereIn('status', ['menunggu', 'diproses'])
            ->whereDate('estimated_ready_at', '<', $today)
            ->whereNotNull('customer_phone')
            ->where('customer_whatsapp_opt_in', true)
            ->whereDoesntHave('notifications', fn ($query) => $query->where('event', 'late'))
            ->orderBy('id')
            ->chunkById(100, function ($orders) use ($notifications, &$lateOrders): void {
                foreach ($orders as $order) {
                    $notifications->queue($order, 'late');
                    $lateOrders++;
                }
            });

        $queued = $notifications->dispatchPending();
        if (! $whatsApp->isConfigured('completed') || ! $whatsApp->isConfigured('late')) {
            $this->warn('Cloud API belum lengkap; notifikasi tersimpan dan menunggu konfigurasi.');
        }

        $this->info("{$lateOrders} pesanan terlambat diperiksa; {$queued} notifikasi masuk antrean.");

        return self::SUCCESS;
    }
}

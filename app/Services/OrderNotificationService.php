<?php

namespace App\Services;

use App\Jobs\SendOrderWhatsAppNotification;
use App\Models\Order;
use App\Models\OrderNotification;

class OrderNotificationService
{
    public function __construct(private readonly WhatsAppCloudApi $whatsApp) {}

    public function queue(Order $order, string $event): ?OrderNotification
    {
        if (! in_array($event, ['completed', 'late'], true)) {
            return null;
        }

        if (! $order->customer_phone || ! $order->customer_whatsapp_opt_in) {
            return null;
        }

        $notification = OrderNotification::firstOrCreate(
            ['order_id' => $order->id, 'event' => $event],
            ['status' => 'pending'],
        );

        $this->dispatchIfReady($notification);

        return $notification->refresh();
    }

    public function dispatchPending(): int
    {
        if (! $this->whatsApp->isConfigured()) {
            return 0;
        }

        $dispatched = 0;
        OrderNotification::query()
            ->where('status', 'pending')
            ->orderBy('id')
            ->chunkById(100, function ($notifications) use (&$dispatched): void {
                foreach ($notifications as $notification) {
                    if ($this->dispatchIfReady($notification)) {
                        $dispatched++;
                    }
                }
            });

        return $dispatched;
    }

    private function dispatchIfReady(OrderNotification $notification): bool
    {
        if (! $this->whatsApp->isConfigured($notification->event)) {
            return false;
        }

        $claimed = OrderNotification::query()
            ->whereKey($notification->id)
            ->where('status', 'pending')
            ->update(['status' => 'queued']);

        if (! $claimed) {
            return false;
        }

        SendOrderWhatsAppNotification::dispatch($notification->id)->afterCommit();

        return true;
    }
}

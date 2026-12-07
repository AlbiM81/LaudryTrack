<?php

namespace App\Jobs;

use App\Models\OrderNotification;
use App\Services\WhatsAppCloudApi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendOrderWhatsAppNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public function __construct(public readonly int $notificationId) {}

    public function handle(WhatsAppCloudApi $whatsApp): void
    {
        $notification = OrderNotification::with('order.owner')->findOrFail($this->notificationId);

        if ($notification->status !== 'queued') {
            return;
        }

        $order = $notification->order;
        if (! $order->customer_phone || ! $order->customer_whatsapp_opt_in) {
            $notification->update([
                'status' => 'skipped',
                'reason' => 'Nomor atau persetujuan WhatsApp pelanggan tidak tersedia.',
            ]);

            return;
        }

        $messageId = $whatsApp->sendTemplate($notification);
        $notification->update([
            'status' => 'sent',
            'provider_message_id' => $messageId,
            'reason' => null,
            'sent_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        OrderNotification::query()
            ->whereKey($this->notificationId)
            ->where('status', 'queued')
            ->update([
                'status' => 'failed',
                'reason' => mb_substr($exception->getMessage(), 0, 2000),
            ]);
    }
}

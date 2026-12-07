<?php

namespace App\Services;

use App\Models\OrderNotification;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhatsAppCloudApi
{
    public function isConfigured(?string $event = null): bool
    {
        $configured = config('services.whatsapp.phone_number_id')
            && config('services.whatsapp.access_token')
            && config('services.whatsapp.api_version');

        if (! $configured) {
            return false;
        }

        return $event === null
            || (bool) config('services.whatsapp.'.($event === 'completed' ? 'completed_template' : 'late_template'));
    }

    public function sendTemplate(OrderNotification $notification): string
    {
        $order = $notification->order;
        $templateKey = $notification->event === 'completed' ? 'completed_template' : 'late_template';
        $templateName = config('services.whatsapp.'.$templateKey);

        if (! $this->isConfigured($notification->event) || ! $templateName) {
            throw new RuntimeException('Konfigurasi WhatsApp Cloud API atau template belum lengkap.');
        }

        $parameters = [
            $order->customer_name,
            $order->order_code,
            $order->service_type,
        ];

        if ($notification->event === 'completed') {
            $parameters[] = $order->owner?->laundry_name ?: ($order->owner?->name ?? 'Laundry');
        } else {
            $parameters[] = $order->estimated_ready_at?->format('d-m-Y') ?? '—';
        }

        $baseUrl = rtrim((string) config('services.whatsapp.base_url'), '/');
        $version = trim((string) config('services.whatsapp.api_version'), '/');
        $phoneNumberId = rawurlencode((string) config('services.whatsapp.phone_number_id'));
        $phone = preg_replace('/\D+/', '', (string) $order->customer_phone);
        $response = Http::acceptJson()
            ->withToken((string) config('services.whatsapp.access_token'))
            ->timeout(15)
            ->post("{$baseUrl}/{$version}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $phone,
                'type' => 'template',
                'template' => [
                    'name' => $templateName,
                    'language' => [
                        'code' => config('services.whatsapp.language', 'id'),
                    ],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => array_map(
                            fn (string $value): array => ['type' => 'text', 'text' => $value],
                            $parameters,
                        ),
                    ]],
                ],
            ]);

        $response->throw();

        $messageId = $response->json('messages.0.id');

        if (! is_string($messageId) || $messageId === '') {
            throw new RuntimeException('WhatsApp Cloud API tidak mengembalikan ID pesan.');
        }

        return $messageId;
    }
}

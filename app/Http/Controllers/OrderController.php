<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderNotification;
use App\Models\Service;
use App\Services\OrderNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function track(string $orderCode): JsonResponse
    {
        $order = Order::query()->where('order_code', $orderCode)->first();

        if (! $order) {
            return response()->json([
                'message' => 'Pesanan dengan kode tersebut tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => [
                'order_code' => $order->order_code,
                'service_type' => $order->service_type,
                'status' => $order->status,
                'estimated_ready_at' => $order->estimated_ready_at?->toDateString(),
                'is_late' => $order->is_late,
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);

        return response()->json([
            'data' => Order::where('owner_id', $ownerId)
                ->with('notifications')
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    public function store(Request $request, OrderNotificationService $notifications): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $usesServiceCatalog = $request->has('service_id');
        $contactRules = [
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9]{8,15}$/'],
            'customer_whatsapp_opt_in' => ['sometimes', 'boolean'],
        ];
        $contactMessages = [
            'customer_phone.required' => 'Nomor WhatsApp pelanggan wajib diisi.',
            'customer_phone.regex' => 'Nomor WhatsApp harus berisi 8 sampai 15 digit, contoh 081234567890.',
        ];
        $validated = $request->validate($usesServiceCatalog ? [
            'customer_name' => ['required', 'string', 'max:255'],
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('owner_id', $ownerId)],
            'quantity' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
            'status' => ['sometimes', 'required', Rule::in(['menunggu', 'diproses', 'selesai', 'diambil'])],
            ...$contactRules,
        ] : [
            'customer_name' => ['required', 'string', 'max:255'],
            'service_type' => ['required', 'string', 'max:100'],
            'weight_kg' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
            'price_per_kg' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'status' => ['sometimes', 'required', Rule::in(['menunggu', 'diproses', 'selesai', 'diambil'])],
            'estimated_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:365'],
            ...$contactRules,
        ], $contactMessages);

        $service = $usesServiceCatalog
            ? Service::where('owner_id', $ownerId)->findOrFail($validated['service_id'])
            : null;
        $quantity = $service ? $validated['quantity'] : $validated['weight_kg'];
        $unitPrice = $service ? $service->price : $validated['price_per_kg'];
        $estimatedDays = $service?->estimated_days ?? ($validated['estimated_days'] ?? null);
        $status = $validated['status'] ?? 'menunggu';
        $customerPhone = $this->normalizePhone($validated['customer_phone']);

        $order = DB::transaction(function () use (
            $ownerId,
            $validated,
            $customerPhone,
            $service,
            $quantity,
            $unitPrice,
            $estimatedDays,
            $status,
        ) {
            $order = Order::create([
                'owner_id' => $ownerId,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $customerPhone,
                'customer_whatsapp_opt_in' => (bool) ($validated['customer_whatsapp_opt_in'] ?? false),
                'service_id' => $service?->id,
                'service_type' => $service?->name ?? $validated['service_type'],
                'weight_kg' => $quantity,
                'quantity' => $quantity,
                'unit' => $service?->unit ?? 'kg',
                'price_per_kg' => $unitPrice,
                'unit_price' => $unitPrice,
                'estimated_days' => $estimatedDays,
                'estimated_ready_at' => $estimatedDays
                    ? today('Asia/Jakarta')->addDays($estimatedDays)->toDateString()
                    : null,
                'order_code' => 'ORD-'.Str::ulid(),
                'total' => $this->calculateTotal($quantity, $unitPrice),
                'status' => $status,
                'completed_at' => in_array($status, ['selesai', 'diambil'], true) ? now() : null,
            ]);

            $this->syncCustomer($ownerId, $validated['customer_name'], $customerPhone);

            return $order;
        });

        $isCompleted = $status === 'selesai';
        $notification = $isCompleted
            ? $notifications->queue($order, 'completed')
            : null;

        return response()->json([
            'message' => $isCompleted
                ? $this->notificationMessage('Pesanan berhasil dibuat.', $order, $notification)
                : 'Pesanan berhasil dibuat.',
            'data' => $order->load('notifications'),
        ], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->ensureOwnedBy($order, $this->currentLaundryOwnerId($request));

        return response()->json(['data' => $order->load('notifications')]);
    }

    public function update(
        Request $request,
        Order $order,
        OrderNotificationService $notifications,
    ): JsonResponse {
        $ownerId = $this->currentLaundryOwnerId($request);
        $this->ensureOwnedBy($order, $ownerId);
        abort_if($order->status === 'dibatalkan', 422, 'Pesanan yang dibatalkan tidak dapat diubah.');

        $previousStatus = $order->status;
        $previousPhone = $order->customer_phone;
        $previousOptIn = $order->customer_whatsapp_opt_in;

        if ($request->has('service_id')) {
            $validated = $request->validate([
                'customer_name' => ['sometimes', 'required', 'string', 'max:255'],
                'customer_phone' => ['sometimes', 'required', 'string', 'max:20', 'regex:/^\+?[0-9]{8,15}$/'],
                'customer_whatsapp_opt_in' => ['sometimes', 'boolean'],
                'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('owner_id', $ownerId)],
                'quantity' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
                'status' => ['sometimes', 'required', Rule::in(['menunggu', 'diproses', 'selesai', 'diambil'])],
            ], [
                'customer_phone.required' => 'Nomor WhatsApp pelanggan wajib diisi.',
                'customer_phone.regex' => 'Nomor WhatsApp harus berisi 8 sampai 15 digit, contoh 081234567890.',
            ]);
            $service = Service::where('owner_id', $ownerId)->findOrFail($validated['service_id']);
            $quantity = $validated['quantity'];
            $unitPrice = $service->price;
            $attributes = [
                ...$validated,
                'service_id' => $service->id,
                'service_type' => $service->name,
                'weight_kg' => $quantity,
                'quantity' => $quantity,
                'unit' => $service->unit,
                'price_per_kg' => $unitPrice,
                'unit_price' => $unitPrice,
                'estimated_days' => $service->estimated_days,
                'estimated_ready_at' => today('Asia/Jakarta')->addDays($service->estimated_days)->toDateString(),
                'total' => $this->calculateTotal($quantity, $unitPrice),
            ];
        } else {
            $validated = $request->validate([
                'customer_name' => ['sometimes', 'required', 'string', 'max:255'],
                'customer_phone' => ['sometimes', 'required', 'string', 'max:20', 'regex:/^\+?[0-9]{8,15}$/'],
                'customer_whatsapp_opt_in' => ['sometimes', 'boolean'],
                'service_type' => ['sometimes', 'required', 'string', 'max:100'],
                'weight_kg' => ['sometimes', 'required', 'numeric', 'min:0.01', 'decimal:0,2'],
                'price_per_kg' => ['sometimes', 'required', 'numeric', 'min:0', 'decimal:0,2'],
                'status' => ['sometimes', 'required', Rule::in(['menunggu', 'diproses', 'selesai', 'diambil'])],
            ], [
                'customer_phone.required' => 'Nomor WhatsApp pelanggan wajib diisi.',
                'customer_phone.regex' => 'Nomor WhatsApp harus berisi 8 sampai 15 digit, contoh 081234567890.',
            ]);

            $weight = $validated['weight_kg'] ?? $order->weight_kg;
            $price = $validated['price_per_kg'] ?? $order->price_per_kg;
            $attributes = [
                ...$validated,
                'quantity' => $weight,
                'unit_price' => $price,
                'total' => $this->calculateTotal($weight, $price),
            ];
        }

        if (array_key_exists('customer_phone', $attributes)) {
            $attributes['customer_phone'] = $this->normalizePhone($attributes['customer_phone']);
        }
        if (array_key_exists('customer_whatsapp_opt_in', $attributes)) {
            $attributes['customer_whatsapp_opt_in'] = (bool) $attributes['customer_whatsapp_opt_in'];
        }

        if (
            $order->payment_status === 'lunas'
            && isset($attributes['total'])
            && number_format((float) $attributes['total'], 2, '.', '') !== number_format((float) $order->total, 2, '.', '')
        ) {
            abort(422, 'Total pesanan yang sudah lunas tidak dapat diubah.');
        }

        $nextStatus = $attributes['status'] ?? $previousStatus;
        if (in_array($nextStatus, ['selesai', 'diambil'], true)) {
            if (! in_array($previousStatus, ['selesai', 'diambil'], true)) {
                $attributes['completed_at'] = now();
            }
        } elseif (in_array($nextStatus, ['menunggu', 'diproses'], true)) {
            $attributes['completed_at'] = null;
        }

        DB::transaction(function () use ($order, $attributes, $ownerId): void {
            $order->update($attributes);

            if (
                ($order->customer_phone !== null)
                && (array_key_exists('customer_name', $attributes) || array_key_exists('customer_phone', $attributes))
            ) {
                $this->syncCustomer($ownerId, $order->customer_name, $order->customer_phone);
            }
        });
        $contactChanged = $order->customer_phone !== $previousPhone
            || $order->customer_whatsapp_opt_in !== $previousOptIn;
        $notification = null;

        $enteredReadyStatus = $order->status === 'selesai'
            && in_array($previousStatus, ['menunggu', 'diproses'], true);
        $shouldNotifyCompleted = $enteredReadyStatus
            || ($order->status === 'selesai' && $previousStatus === 'selesai' && $contactChanged);
        if ($shouldNotifyCompleted) {
            $notification = $notifications->queue($order, 'completed');
        }

        return response()->json([
            'message' => $shouldNotifyCompleted
                ? $this->notificationMessage('Pesanan berhasil diperbarui.', $order, $notification)
                : 'Pesanan berhasil diperbarui.',
            'data' => $order->refresh()->load('notifications'),
        ]);
    }

    public function destroy(Request $request, Order $order): JsonResponse
    {
        $this->ensureOwnedBy($order, $this->currentLaundryOwnerId($request));
        $order->update(['status' => 'dibatalkan']);

        return response()->json([
            'message' => 'Pesanan berhasil dibatalkan.',
            'data' => $order->refresh(),
        ]);
    }

    public function recordPayment(Request $request, Order $order): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $this->ensureOwnedBy($order, $ownerId);
        $validated = $request->validate([
            'method' => ['required', Rule::in(['tunai', 'transfer', 'qris'])],
        ]);

        $order = DB::transaction(function () use ($order, $ownerId, $validated): Order {
            $lockedOrder = Order::query()
                ->where('owner_id', $ownerId)
                ->lockForUpdate()
                ->findOrFail($order->id);

            abort_if($lockedOrder->status === 'dibatalkan', 422, 'Pembayaran pesanan yang dibatalkan tidak dapat dicatat.');
            abort_if($lockedOrder->payment_status === 'lunas', 422, 'Pesanan ini sudah lunas.');

            $lockedOrder->update([
                'payment_status' => 'lunas',
                'payment_method' => $validated['method'],
                'paid_at' => now('Asia/Jakarta'),
            ]);

            return $lockedOrder->refresh();
        });

        return response()->json([
            'message' => 'Pembayaran berhasil dicatat.',
            'data' => $order,
        ]);
    }

    private function calculateTotal(string|int|float $weight, string|int|float $price): string
    {
        return number_format(round((float) $weight * (float) $price, 2), 2, '.', '');
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    private function syncCustomer(int $ownerId, string $name, string $phone): void
    {
        $normalizedPhone = $this->normalizePhone($phone);
        $phoneVariants = [
            $phone,
            preg_replace('/\D+/', '', $phone),
            $normalizedPhone,
            '+'.$normalizedPhone,
        ];

        if (str_starts_with($normalizedPhone, '62')) {
            $phoneVariants[] = '0'.substr($normalizedPhone, 2);
            $phoneVariants[] = '8'.substr($normalizedPhone, 2);
        }

        $customer = Customer::query()
            ->where('owner_id', $ownerId)
            ->whereIn('phone_number', array_unique($phoneVariants))
            ->first();

        if (! $customer) {
            $customer = Customer::query()
                ->where('owner_id', $ownerId)
                ->get(['id', 'phone_number'])
                ->first(fn (Customer $candidate): bool => $this->normalizePhone($candidate->phone_number) === $normalizedPhone);

            if ($customer) {
                $customer = Customer::findOrFail($customer->id);
            }
        }

        if ($customer) {
            $customer->update(['name' => $name, 'phone_number' => $normalizedPhone]);

            return;
        }

        Customer::create([
            'owner_id' => $ownerId,
            'name' => $name,
            'phone_number' => $normalizedPhone,
        ]);
    }

    private function notificationMessage(string $message, Order $order, ?OrderNotification $notification): string
    {
        if (! $order->customer_phone || ! $order->customer_whatsapp_opt_in) {
            return $message.' Notifikasi WhatsApp tidak dikirim karena nomor atau persetujuan pelanggan belum tersedia.';
        }

        if (! $notification) {
            return $message;
        }

        return match ($notification->status) {
            'sent' => $message.' Notifikasi WhatsApp berhasil dikirim.',
            'queued' => $message.' Notifikasi WhatsApp masuk antrean.',
            default => $message.' Notifikasi WhatsApp menunggu konfigurasi atau worker antrean.',
        };
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderNotification;
use App\Models\Service;
use App\Services\OrderNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'status' => ['sometimes', Rule::in(['menunggu', 'diproses', 'selesai', 'diambil', 'dibatalkan', 'terlambat'])],
            'search' => ['sometimes', 'string', 'max:100'],
        ]);
        $ownerOrders = Order::query()->where('owner_id', $ownerId);
        $today = now('Asia/Jakarta')->toDateString();
        $summary = [
            'total' => (clone $ownerOrders)->count(),
            'active' => (clone $ownerOrders)->whereNotIn('status', ['dibatalkan', 'diambil'])->count(),
            'pending' => (clone $ownerOrders)->where('status', 'menunggu')->count(),
            'late' => (clone $ownerOrders)
                ->whereIn('status', ['menunggu', 'diproses'])
                ->whereDate('estimated_ready_at', '<', $today)
                ->count(),
        ];

        $query = clone $ownerOrders;
        if (isset($validated['search']) && $validated['search'] !== '') {
            $search = $validated['search'];
            $query->where(function ($orders) use ($search): void {
                $orders->where('order_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('service_type', 'like', "%{$search}%");
            });
        }
        if (($validated['status'] ?? null) === 'terlambat') {
            $query->whereIn('status', ['menunggu', 'diproses'])
                ->whereDate('estimated_ready_at', '<', $today)
                ->orderBy('estimated_ready_at')
                ->orderBy('created_at');
        } else {
            if (isset($validated['status'])) {
                $query->where('status', $validated['status']);
            }
            $query->orderByDesc('created_at');
        }

        $orders = $query->paginate($validated['per_page'] ?? 25);

        return response()->json([
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'summary' => $summary,
            ],
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $base = Order::query()->where('owner_id', $ownerId);
        $statusCounts = (clone $base)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();
        $active = (clone $base)->whereNotIn('status', ['dibatalkan', 'diambil']);
        $today = now('Asia/Jakarta')->toDateString();
        $late = (clone $base)
            ->whereIn('status', ['menunggu', 'diproses'])
            ->whereDate('estimated_ready_at', '<', $today);
        $attention = (clone $base)->whereIn('status', ['menunggu', 'diproses']);
        $chartStart = now('Asia/Jakarta')->startOfDay()->subDays(6);
        $dailyCounts = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $date = $chartStart->copy()->addDays($offset);
            $from = $date->copy()->startOfDay()->utc();
            $to = $date->copy()->endOfDay()->utc();
            $dailyCounts[] = [
                'date' => $date->toDateString(),
                'count' => (clone $base)->whereBetween('created_at', [$from, $to])->count(),
            ];
        }

        return response()->json([
            'data' => [
                'status_counts' => $statusCounts,
                'active_count' => (clone $active)->count(),
                'active_total' => (clone $active)->sum('total'),
                'late_count' => (clone $late)->count(),
                'attention_count' => (clone $attention)->count(),
                'daily_counts' => $dailyCounts,
                'attention_orders' => (clone $attention)
                    ->orderByRaw('estimated_ready_at IS NULL')
                    ->orderBy('estimated_ready_at')
                    ->orderBy('created_at')
                    ->limit(8)
                    ->get(),
                'active_orders' => (clone $active)
                    ->orderByDesc('created_at')
                    ->limit(10)
                    ->get(),
            ],
        ]);
    }

    public function payments(Request $request): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'filter' => ['sometimes', Rule::in(['all', 'paid', 'unpaid'])],
            'search' => ['sometimes', 'string', 'max:100'],
        ]);
        $relevantOrders = Order::query()
            ->where('owner_id', $ownerId)
            ->where(function ($orders): void {
                $orders->where('status', '!=', 'dibatalkan')
                    ->orWhere('payment_status', 'lunas');
            });
        $paidOrders = (clone $relevantOrders)->where('payment_status', 'lunas');
        $unpaidOrders = (clone $relevantOrders)->where('payment_status', '!=', 'lunas');
        $query = clone $relevantOrders;

        if (($validated['filter'] ?? 'all') === 'paid') {
            $query->where('payment_status', 'lunas');
        } elseif (($validated['filter'] ?? 'all') === 'unpaid') {
            $query->where('payment_status', '!=', 'lunas');
        }
        if (isset($validated['search']) && $validated['search'] !== '') {
            $search = $validated['search'];
            $query->where(function ($orders) use ($search): void {
                $orders->where('order_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        $orders = $query->orderByDesc('created_at')->paginate($validated['per_page'] ?? 25);

        return response()->json([
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'summary' => [
                    'total' => (clone $relevantOrders)->count(),
                    'paid_count' => (clone $paidOrders)->count(),
                    'unpaid_count' => (clone $unpaidOrders)->count(),
                    'paid_total' => (clone $paidOrders)->sum('payment_amount'),
                    'unpaid_total' => (clone $unpaidOrders)->sum('total'),
                ],
            ],
        ]);
    }

    public function report(Request $request): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $validated = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $start = Carbon::parse($validated['start_date'], 'Asia/Jakarta')->startOfDay()->utc();
        $end = Carbon::parse($validated['end_date'], 'Asia/Jakarta')->endOfDay()->utc();
        $periodOrders = Order::query()
            ->where('owner_id', $ownerId)
            ->whereBetween('created_at', [$start, $end]);
        $billableOrders = (clone $periodOrders)->where('status', '!=', 'dibatalkan');
        $paidOrders = (clone $billableOrders)->where('payment_status', 'lunas');
        $unpaidOrders = (clone $billableOrders)->where('payment_status', '!=', 'lunas');
        $orders = (clone $periodOrders)
            ->orderByDesc('created_at')
            ->paginate($validated['per_page'] ?? 25);

        return response()->json([
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'summary' => [
                    'order_total' => (clone $billableOrders)->sum('total'),
                    'paid_total' => (clone $paidOrders)->sum('payment_amount'),
                    'unpaid_total' => (clone $unpaidOrders)->sum('total'),
                ],
            ],
        ]);
    }

    public function store(Request $request, OrderNotificationService $notifications): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $contactRules = [
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9]{8,15}$/'],
            'customer_whatsapp_opt_in' => ['sometimes', 'boolean'],
        ];
        $contactMessages = [
            'customer_phone.required' => 'Nomor WhatsApp pelanggan wajib diisi.',
            'customer_phone.regex' => 'Nomor WhatsApp harus berisi 8 sampai 15 digit, contoh 081234567890.',
        ];
        if ($request->has('items')) {
            $validated = $request->validate([
                'customer_name' => ['required', 'string', 'max:255'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('owner_id', $ownerId)],
                'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
                'status' => ['sometimes', Rule::in(['menunggu'])],
                ...$contactRules,
            ], $contactMessages);
            $lineItems = $this->resolveServiceItems($validated['items'], $ownerId);
        } elseif ($request->has('service_id')) {
            $validated = $request->validate([
                'customer_name' => ['required', 'string', 'max:255'],
                'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('owner_id', $ownerId)],
                'quantity' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
                'status' => ['sometimes', Rule::in(['menunggu'])],
                ...$contactRules,
            ], $contactMessages);
            $lineItems = $this->resolveServiceItems([[
                'service_id' => $validated['service_id'],
                'quantity' => $validated['quantity'],
            ]], $ownerId);
        } else {
            $validated = $request->validate([
                'customer_name' => ['required', 'string', 'max:255'],
                'service_type' => ['required', 'string', 'max:100'],
                'weight_kg' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
                'price_per_kg' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
                'status' => ['sometimes', Rule::in(['menunggu'])],
                'estimated_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:365'],
                ...$contactRules,
            ], $contactMessages);
            $lineItems = [];
        }

        $summary = $lineItems ? $this->summarizeItems($lineItems) : null;
        $quantity = $summary['quantity'] ?? $validated['weight_kg'];
        $unitPrice = $summary['unit_price'] ?? $validated['price_per_kg'];
        $estimatedDays = $summary['estimated_days'] ?? ($validated['estimated_days'] ?? null);
        $serviceType = $summary['service_type'] ?? $validated['service_type'];
        $unit = $summary['unit'] ?? 'kg';
        $status = 'menunggu';
        $customerPhone = $this->normalizePhone($validated['customer_phone']);
        $actorId = (int) $request->user()->getKey();

        $order = DB::transaction(function () use (
            $ownerId,
            $validated,
            $customerPhone,
            $lineItems,
            $summary,
            $quantity,
            $unitPrice,
            $estimatedDays,
            $serviceType,
            $unit,
            $status,
            $actorId,
        ) {
            $order = Order::create([
                'owner_id' => $ownerId,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $customerPhone,
                'customer_whatsapp_opt_in' => (bool) ($validated['customer_whatsapp_opt_in'] ?? false),
                'service_id' => count($lineItems) === 1 ? $lineItems[0]['service_id'] : null,
                'service_type' => $serviceType,
                'weight_kg' => $quantity,
                'quantity' => $quantity,
                'unit' => $unit,
                'price_per_kg' => $unitPrice,
                'unit_price' => $unitPrice,
                'estimated_days' => $estimatedDays,
                'estimated_ready_at' => $estimatedDays
                    ? today('Asia/Jakarta')->addDays($estimatedDays)->toDateString()
                    : null,
                'order_code' => 'ORD-'.Str::ulid(),
                'total' => $summary['total'] ?? $this->calculateTotal($quantity, $unitPrice),
                'status' => $status,
                'completed_at' => null,
            ]);

            if ($lineItems) {
                $order->items()->createMany($lineItems);
            }
            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => $status,
                'changed_by' => $actorId,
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
            'data' => $order->load(['notifications', 'items', 'statusHistories']),
        ], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->ensureOwnedBy($order, $this->currentLaundryOwnerId($request));

        return response()->json(['data' => $order->load(['notifications', 'items', 'statusHistories'])]);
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
        $replaceItems = false;
        $lineItems = [];

        if ($request->has('items')) {
            $validated = $request->validate([
                'customer_name' => ['sometimes', 'required', 'string', 'max:255'],
                'customer_phone' => ['sometimes', 'required', 'string', 'max:20', 'regex:/^\+?[0-9]{8,15}$/'],
                'customer_whatsapp_opt_in' => ['sometimes', 'boolean'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('owner_id', $ownerId)],
                'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
                'status' => ['sometimes', 'required', Rule::in(['menunggu', 'diproses', 'selesai', 'diambil'])],
            ], [
                'customer_phone.required' => 'Nomor WhatsApp pelanggan wajib diisi.',
                'customer_phone.regex' => 'Nomor WhatsApp harus berisi 8 sampai 15 digit, contoh 081234567890.',
            ]);
            $lineItems = $this->resolveServiceItems($validated['items'], $ownerId);
            $summary = $this->summarizeItems($lineItems);
            $replaceItems = true;
            $attributes = [
                ...$validated,
                'service_id' => count($lineItems) === 1 ? $lineItems[0]['service_id'] : null,
                'service_type' => $summary['service_type'],
                'weight_kg' => $summary['quantity'],
                'quantity' => $summary['quantity'],
                'unit' => $summary['unit'],
                'price_per_kg' => $summary['unit_price'],
                'unit_price' => $summary['unit_price'],
                'estimated_days' => $summary['estimated_days'],
                'estimated_ready_at' => today('Asia/Jakarta')->addDays($summary['estimated_days'])->toDateString(),
                'total' => $summary['total'],
            ];
        } elseif ($request->has('service_id')) {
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
            $lineItems = $this->resolveServiceItems([[
                'service_id' => $validated['service_id'],
                'quantity' => $validated['quantity'],
            ]], $ownerId);
            $summary = $this->summarizeItems($lineItems);
            $replaceItems = true;
            $attributes = [
                ...$validated,
                'service_id' => $lineItems[0]['service_id'],
                'service_type' => $summary['service_type'],
                'weight_kg' => $summary['quantity'],
                'quantity' => $summary['quantity'],
                'unit' => $summary['unit'],
                'price_per_kg' => $summary['unit_price'],
                'unit_price' => $summary['unit_price'],
                'estimated_days' => $summary['estimated_days'],
                'estimated_ready_at' => today('Asia/Jakarta')->addDays($summary['estimated_days'])->toDateString(),
                'total' => $summary['total'],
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

        if (isset($attributes['status']) && $attributes['status'] !== $previousStatus) {
            $allowedNextStatuses = [
                'menunggu' => ['diproses'],
                'diproses' => ['selesai'],
                'selesai' => ['diambil'],
                'diambil' => [],
            ];
            abort_unless(
                in_array($attributes['status'], $allowedNextStatuses[$previousStatus] ?? [], true),
                422,
                "Transisi status dari {$previousStatus} ke {$attributes['status']} tidak diizinkan.",
            );
        }

        if (array_key_exists('customer_phone', $attributes)) {
            $attributes['customer_phone'] = $this->normalizePhone($attributes['customer_phone']);
        }
        if (array_key_exists('customer_whatsapp_opt_in', $attributes)) {
            $attributes['customer_whatsapp_opt_in'] = (bool) $attributes['customer_whatsapp_opt_in'];
        }
        unset($attributes['items']);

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

        $actorId = (int) $request->user()->getKey();
        DB::transaction(function () use ($order, $attributes, $ownerId, $replaceItems, $lineItems, $previousStatus, $actorId): void {
            $order->update($attributes);

            if ($replaceItems) {
                $order->items()->delete();
                $order->items()->createMany($lineItems);
            }
            if ($order->status !== $previousStatus) {
                $order->statusHistories()->create([
                    'from_status' => $previousStatus,
                    'to_status' => $order->status,
                    'changed_by' => $actorId,
                ]);
            }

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
            'data' => $order->refresh()->load(['notifications', 'items', 'statusHistories']),
        ]);
    }

    public function destroy(Request $request, Order $order): JsonResponse
    {
        $this->ensureOwnedBy($order, $this->currentLaundryOwnerId($request));
        abort_unless(in_array($order->status, ['menunggu', 'diproses'], true), 422, 'Pesanan hanya dapat dibatalkan sebelum selesai.');
        $previousStatus = $order->status;
        $actorId = (int) $request->user()->getKey();
        DB::transaction(function () use ($order, $previousStatus, $actorId): void {
            $order->update(['status' => 'dibatalkan']);
            $order->statusHistories()->create([
                'from_status' => $previousStatus,
                'to_status' => 'dibatalkan',
                'changed_by' => $actorId,
            ]);
        });

        return response()->json([
            'message' => 'Pesanan berhasil dibatalkan.',
            'data' => $order->refresh()->load('statusHistories'),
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
                'payment_amount' => $lockedOrder->total,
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

    public function updatePayment(Request $request, Order $order): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $this->ensureOwnedBy($order, $ownerId);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['lunas', 'belum_dibayar'])],
            'method' => ['required_if:status,lunas', 'nullable', Rule::in(['tunai', 'transfer', 'qris'])],
        ]);

        $order = DB::transaction(function () use ($order, $ownerId, $validated): Order {
            $lockedOrder = Order::query()
                ->where('owner_id', $ownerId)
                ->lockForUpdate()
                ->findOrFail($order->id);
            abort_if($lockedOrder->status === 'dibatalkan', 422, 'Pembayaran pesanan yang dibatalkan tidak dapat diubah.');

            $isPaid = $validated['status'] === 'lunas';
            $lockedOrder->update([
                'payment_status' => $validated['status'],
                'payment_amount' => $isPaid ? $lockedOrder->total : 0,
                'payment_method' => $isPaid ? $validated['method'] : null,
                'paid_at' => $isPaid ? now('Asia/Jakarta') : null,
            ]);

            return $lockedOrder->refresh();
        });

        return response()->json([
            'message' => 'Status pembayaran berhasil diperbarui.',
            'data' => $order,
        ]);
    }

    /**
     * @param  array<int, array{service_id: int|string, quantity: int|float|string}>  $items
     * @return array<int, array{service_id: int, service_name: string, quantity: int|float|string, unit: string, unit_price: string, estimated_days: int, subtotal: string}>
     */
    private function resolveServiceItems(array $items, int $ownerId): array
    {
        return array_map(function (array $item) use ($ownerId): array {
            $service = Service::query()
                ->where('owner_id', $ownerId)
                ->findOrFail($item['service_id']);
            $quantity = $item['quantity'];

            return [
                'service_id' => (int) $service->id,
                'service_name' => $service->name,
                'quantity' => $quantity,
                'unit' => $service->unit,
                'unit_price' => $service->price,
                'estimated_days' => $service->estimated_days,
                'subtotal' => $this->calculateTotal($quantity, $service->price),
            ];
        }, $items);
    }

    /**
     * @param  array<int, array{service_id: int, service_name: string, quantity: int|float|string, unit: string, unit_price: string, estimated_days: int, subtotal: string}>  $items
     * @return array{quantity: string, unit_price: string, unit: string, service_type: string, estimated_days: int, total: string}
     */
    private function summarizeItems(array $items): array
    {
        $units = array_values(array_unique(array_column($items, 'unit')));
        $names = array_values(array_unique(array_column($items, 'service_name')));

        return [
            'quantity' => number_format(array_sum(array_column($items, 'quantity')), 2, '.', ''),
            'unit_price' => $items[0]['unit_price'],
            'unit' => count($units) === 1 ? $units[0] : 'item',
            'service_type' => implode(' + ', $names),
            'estimated_days' => max(array_column($items, 'estimated_days')),
            'total' => number_format(round(array_sum(array_map(
                static fn (array $item): float => (float) $item['subtotal'],
                $items,
            )), 2), 2, '.', ''),
        ];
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

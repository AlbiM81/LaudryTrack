<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function track(string $orderCode): JsonResponse
    {
        $order = Order::query()->where('order_code', $orderCode)->first();

        if (!$order) {
            return response()->json([
                'message' => 'Pesanan dengan kode tersebut tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => [
                'order_code' => $order->order_code,
                'service_type' => $order->service_type,
                'status' => $order->status,
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);

        return response()->json([
            'data' => Order::where('owner_id', $ownerId)->orderByDesc('created_at')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $usesServiceCatalog = $request->has('service_id');
        $validated = $request->validate($usesServiceCatalog ? [
            'customer_name' => ['required', 'string', 'max:255'],
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('owner_id', $ownerId)],
            'quantity' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
            'status' => ['sometimes', 'required', Rule::in(['menunggu', 'diproses', 'selesai', 'diambil'])],
        ] : [
            'customer_name' => ['required', 'string', 'max:255'],
            'service_type' => ['required', 'string', 'max:100'],
            'weight_kg' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
            'price_per_kg' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'status' => ['sometimes', 'required', Rule::in(['menunggu', 'diproses', 'selesai', 'diambil'])],
        ]);

        $service = $usesServiceCatalog
            ? Service::where('owner_id', $ownerId)->findOrFail($validated['service_id'])
            : null;
        $quantity = $service ? $validated['quantity'] : $validated['weight_kg'];
        $unitPrice = $service ? $service->price : $validated['price_per_kg'];

        $order = Order::create([
            'owner_id' => $ownerId,
            'customer_name' => $validated['customer_name'],
            'service_id' => $service?->id,
            'service_type' => $service?->name ?? $validated['service_type'],
            'weight_kg' => $quantity,
            'quantity' => $quantity,
            'unit' => $service?->unit ?? 'kg',
            'price_per_kg' => $unitPrice,
            'unit_price' => $unitPrice,
            'estimated_days' => $service?->estimated_days,
            'order_code' => 'ORD-'.Str::ulid(),
            'total' => $this->calculateTotal($quantity, $unitPrice),
            'status' => $validated['status'] ?? 'menunggu',
        ]);

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'data' => $order,
        ], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->ensureOwnedBy($order, $this->currentLaundryOwnerId($request));

        return response()->json(['data' => $order]);
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $this->ensureOwnedBy($order, $ownerId);
        abort_if($order->status === 'dibatalkan', 422, 'Pesanan yang dibatalkan tidak dapat diubah.');

        if ($request->has('service_id')) {
            $validated = $request->validate([
                'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('owner_id', $ownerId)],
                'quantity' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
                'status' => ['sometimes', 'required', Rule::in(['menunggu', 'diproses', 'selesai', 'diambil'])],
            ]);
            $service = Service::where('owner_id', $ownerId)->findOrFail($validated['service_id']);
            $quantity = $validated['quantity'];
            $unitPrice = $service->price;

            $order->update([
                'service_id' => $service->id,
                'service_type' => $service->name,
                'weight_kg' => $quantity,
                'quantity' => $quantity,
                'unit' => $service->unit,
                'price_per_kg' => $unitPrice,
                'unit_price' => $unitPrice,
                'estimated_days' => $service->estimated_days,
                'total' => $this->calculateTotal($quantity, $unitPrice),
                ...array_intersect_key($validated, ['status' => true]),
            ]);

            return response()->json([
                'message' => 'Pesanan berhasil diperbarui.',
                'data' => $order->refresh(),
            ]);
        }

        $validated = $request->validate([
            'customer_name' => ['sometimes', 'required', 'string', 'max:255'],
            'service_type' => ['sometimes', 'required', 'string', 'max:100'],
            'weight_kg' => ['sometimes', 'required', 'numeric', 'min:0.01', 'decimal:0,2'],
            'price_per_kg' => ['sometimes', 'required', 'numeric', 'min:0', 'decimal:0,2'],
            'status' => ['sometimes', 'required', Rule::in(['menunggu', 'diproses', 'selesai', 'diambil'])],
        ]);

        $weight = $validated['weight_kg'] ?? $order->weight_kg;
        $price = $validated['price_per_kg'] ?? $order->price_per_kg;
        $order->update([
            ...$validated,
            'quantity' => $weight,
            'unit_price' => $price,
            'total' => $this->calculateTotal($weight, $price),
        ]);

        return response()->json([
            'message' => 'Pesanan berhasil diperbarui.',
            'data' => $order->refresh(),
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

    private function calculateTotal(string|int|float $weight, string|int|float $price): string
    {
        return number_format(round((float) $weight * (float) $price, 2), 2, '.', '');
    }
}

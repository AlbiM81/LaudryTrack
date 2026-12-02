<?php

namespace App\Http\Controllers;

use App\Models\Order;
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

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Order::orderByDesc('created_at')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'service_type' => ['required', 'string', 'max:100'],
            'weight_kg' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
            'price_per_kg' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'status' => ['sometimes', 'required', Rule::in(['menunggu', 'diproses', 'selesai', 'diambil'])],
        ]);

        $order = Order::create([
            ...$validated,
            'order_code' => 'ORD-'.Str::ulid(),
            'total' => $this->calculateTotal($validated['weight_kg'], $validated['price_per_kg']),
            'status' => $validated['status'] ?? 'menunggu',
        ]);

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'data' => $order,
        ], 201);
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json(['data' => $order]);
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        abort_if($order->status === 'dibatalkan', 422, 'Pesanan yang dibatalkan tidak dapat diubah.');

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
            'total' => $this->calculateTotal($weight, $price),
        ]);

        return response()->json([
            'message' => 'Pesanan berhasil diperbarui.',
            'data' => $order->refresh(),
        ]);
    }

    public function destroy(Order $order): JsonResponse
    {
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

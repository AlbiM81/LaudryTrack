<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);

        return response()->json([
            'data' => Customer::query()->where('owner_id', $ownerId)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'max:30'],
        ]);

        $customer = Customer::create([...$validated, 'owner_id' => $ownerId]);

        return response()->json([
            'message' => 'Pelanggan berhasil ditambahkan.',
            'data' => $customer,
        ], 201);
    }

    public function show(Request $request, Customer $customer): JsonResponse
    {
        $this->ensureOwnedBy($customer, $this->currentLaundryOwnerId($request));

        return response()->json(['data' => $customer]);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $this->ensureOwnedBy($customer, $this->currentLaundryOwnerId($request));
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone_number' => ['sometimes', 'required', 'string', 'max:30'],
        ]);

        $customer->update($validated);

        return response()->json([
            'message' => 'Data pelanggan berhasil diperbarui.',
            'data' => $customer->refresh(),
        ]);
    }

    public function destroy(Request $request, Customer $customer): JsonResponse
    {
        $this->ensureOwnedBy($customer, $this->currentLaundryOwnerId($request));
        $customer->delete();

        return response()->json([
            'message' => 'Pelanggan berhasil dihapus.',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);

        return response()->json([
            'data' => Service::query()->where('owner_id', $ownerId)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('services', 'name')->where('owner_id', $ownerId)],
            'price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'unit' => ['required', 'string', 'max:30'],
            'estimated_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $service = Service::create([...$validated, 'owner_id' => $ownerId]);

        return response()->json([
            'message' => 'Layanan berhasil ditambahkan.',
            'data' => $service,
        ], 201);
    }

    public function update(Request $request, Service $service): JsonResponse
    {
        $ownerId = $this->currentLaundryOwnerId($request);
        $this->ensureOwnedBy($service, $ownerId);
        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('services', 'name')->where('owner_id', $ownerId)->ignore($service->id),
            ],
            'price' => ['sometimes', 'required', 'numeric', 'min:0', 'decimal:0,2'],
            'unit' => ['sometimes', 'required', 'string', 'max:30'],
            'estimated_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:365'],
        ]);

        $service->update($validated);

        return response()->json([
            'message' => 'Layanan berhasil diperbarui.',
            'data' => $service->refresh(),
        ]);
    }

    public function destroy(Request $request, Service $service): JsonResponse
    {
        $this->ensureOwnedBy($service, $this->currentLaundryOwnerId($request));
        $service->delete();

        return response()->json([
            'message' => 'Layanan berhasil dihapus.',
        ]);
    }
}

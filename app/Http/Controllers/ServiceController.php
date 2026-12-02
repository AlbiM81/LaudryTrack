<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Service::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:services,name'],
            'price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'unit' => ['required', 'string', 'max:30'],
            'estimated_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $service = Service::create($validated);

        return response()->json([
            'message' => 'Layanan berhasil ditambahkan.',
            'data' => $service,
        ], 201);
    }

    public function update(Request $request, Service $service): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('services', 'name')->ignore($service->id)],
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

    public function destroy(Service $service): JsonResponse
    {
        $service->delete();

        return response()->json([
            'message' => 'Layanan berhasil dihapus.',
        ]);
    }
}

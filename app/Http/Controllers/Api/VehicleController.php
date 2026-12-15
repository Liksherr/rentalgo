<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use App\Services\RentalBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:vehicle_categories,id'],
            'status' => ['nullable', Rule::in(['available', 'reserved', 'rented', 'maintenance'])],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
            'starts_on' => ['required_with:ends_on', 'date', 'after_or_equal:today'],
            'ends_on' => ['required_with:starts_on', 'date', 'after_or_equal:starts_on'],
        ]);

        $vehicles = Vehicle::query()
            ->with('category')
            ->when(isset($validated['q']), function ($query) use ($validated): void {
                $term = '%'.$validated['q'].'%';
                $query->where(fn ($subQuery) => $subQuery
                    ->where('brand', 'like', $term)
                    ->orWhere('model', 'like', $term)
                    ->orWhere('plate_number', 'like', $term));
            })
            ->when(isset($validated['category']), fn ($query) => $query->where('vehicle_category_id', $validated['category']))
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->when(isset($validated['starts_on'], $validated['ends_on']), function ($query) use ($validated): void {
                $query->where('status', '!=', 'maintenance')
                    ->whereDoesntHave('rentals', fn ($rentals) => $rentals
                        ->whereIn('status', ['pending', 'confirmed', 'ongoing'])
                        ->whereDate('starts_on', '<=', $validated['ends_on'])
                        ->whereDate('ends_on', '>=', $validated['starts_on']));
            })
            ->orderBy('brand')
            ->paginate($validated['per_page'] ?? 12);

        return response()->json([
            'success' => true,
            'message' => 'Daftar kendaraan berhasil diambil.',
            'data' => VehicleResource::collection($vehicles->items())->resolve(),
            'meta' => [
                'current_page' => $vehicles->currentPage(),
                'last_page' => $vehicles->lastPage(),
                'per_page' => $vehicles->perPage(),
                'total' => $vehicles->total(),
            ],
        ]);
    }

    public function show(Vehicle $vehicle): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail kendaraan berhasil diambil.',
            'data' => (new VehicleResource($vehicle->load('category')))->resolve(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedVehicle($request);
        try {
            $vehicle = Vehicle::create($data);
        } catch (\Throwable $exception) {
            if (isset($data['photo_path'])) {
                Storage::disk('public')->delete($data['photo_path']);
            }
            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'Kendaraan berhasil dibuat.',
            'data' => (new VehicleResource($vehicle->load('category')))->resolve(),
        ], 201);
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        $data = $this->validatedVehicle($request, $vehicle);
        $oldPhotoPath = $vehicle->photo_path;
        try {
            $vehicle->update($data);
        } catch (\Throwable $exception) {
            if (isset($data['photo_path'])) {
                Storage::disk('public')->delete($data['photo_path']);
            }
            throw $exception;
        }
        if (isset($data['photo_path']) && $oldPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kendaraan berhasil diperbarui.',
            'data' => (new VehicleResource($vehicle->fresh()->load('category')))->resolve(),
        ]);
    }

    public function destroy(Vehicle $vehicle): JsonResponse
    {
        abort_if($vehicle->rentals()->exists(), 409, 'Kendaraan masih memiliki riwayat rental.');
        if ($vehicle->photo_path) {
            Storage::disk('public')->delete($vehicle->photo_path);
        }
        $vehicle->delete();

        return response()->json(['success' => true, 'message' => 'Kendaraan berhasil dihapus.', 'data' => null]);
    }

    public function estimate(Request $request, RentalBookingService $bookingService): JsonResponse
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);
        $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        $estimate = $bookingService->estimate($vehicle, $data['starts_on'], $data['ends_on']);

        return response()->json([
            'success' => true,
            'message' => 'Estimasi biaya berhasil dihitung.',
            'data' => ['vehicle_id' => $vehicle->id, ...$estimate],
        ]);
    }

    public function availability(Request $request, RentalBookingService $bookingService): JsonResponse
    {
        $data = $request->validate([
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);

        $vehicles = Vehicle::with('category')->where('status', '!=', 'maintenance')->orderBy('brand')->get()
            ->filter(fn (Vehicle $vehicle): bool => $bookingService->isAvailable($vehicle, $data['starts_on'], $data['ends_on']))
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Kendaraan tersedia pada rentang tanggal tersebut.',
            'data' => VehicleResource::collection($vehicles)->resolve(),
        ]);
    }

    private function validatedVehicle(Request $request, ?Vehicle $vehicle = null): array
    {
        $data = $request->validate([
            'vehicle_category_id' => ['required', 'exists:vehicle_categories,id'],
            'plate_number' => ['required', 'string', 'max:20', Rule::unique('vehicles', 'plate_number')->ignore($vehicle?->id)],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:1950,'.(now()->year + 1)],
            'seats' => ['nullable', 'integer', 'between:1,99'],
            'daily_rate' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['available', 'maintenance'])],
            'description' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('vehicles', 'public');
        }
        unset($data['photo']);

        return $data;
    }
}

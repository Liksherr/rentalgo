<?php

namespace App\Http\Controllers;

use App\Http\Requests\VehicleRequest;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $vehicles = Vehicle::query()
            ->with('category')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(function ($subQuery) use ($term): void {
                    $subQuery->where('brand', 'like', $term)
                        ->orWhere('model', 'like', $term)
                        ->orWhere('plate_number', 'like', $term);
                });
            })
            ->when($request->filled('category'), fn ($query) => $query->where('vehicle_category_id', $request->integer('category')))
            ->when(! $request->user()?->hasRole('admin', 'staff'), fn ($query) => $query->where('status', '!=', 'maintenance'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('vehicles.index', [
            'vehicles' => $vehicles,
            'categories' => VehicleCategory::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('vehicles.form', [
            'vehicle' => new Vehicle,
            'categories' => VehicleCategory::orderBy('name')->get(),
        ]);
    }

    public function store(VehicleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('vehicles', 'public');
        }
        unset($data['photo']);

        try {
            $vehicle = Vehicle::create($data);
        } catch (\Throwable $exception) {
            if (isset($data['photo_path'])) {
                Storage::disk('public')->delete($data['photo_path']);
            }
            throw $exception;
        }

        return redirect()->route('vehicles.show', $vehicle)->with('success', 'Kendaraan berhasil ditambahkan.');
    }

    public function show(Vehicle $vehicle): View
    {
        $vehicle->load('category');

        return view('vehicles.show', compact('vehicle'));
    }

    public function edit(Vehicle $vehicle): View
    {
        return view('vehicles.form', [
            'vehicle' => $vehicle,
            'categories' => VehicleCategory::orderBy('name')->get(),
        ]);
    }

    public function update(VehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validated();
        $oldPhotoPath = $vehicle->photo_path;
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('vehicles', 'public');
        }
        unset($data['photo']);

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

        return redirect()->route('vehicles.show', $vehicle)->with('success', 'Data kendaraan berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Vehicle $vehicle): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'staff'), 403);
        $data = $request->validate(['status' => ['required', 'in:available,maintenance']]);
        abort_if(
            $vehicle->rentals()->whereIn('status', ['pending', 'confirmed', 'ongoing'])->exists(),
            409,
            'Status unit tidak dapat diubah karena masih memiliki rental aktif.',
        );

        $vehicle->update(['status' => $data['status']]);

        return back()->with('success', 'Status unit kendaraan berhasil diperbarui.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        abort_unless(request()->user()?->hasRole('admin'), 403);
        abort_if($vehicle->rentals()->exists(), 409, 'Kendaraan masih memiliki riwayat rental.');

        if ($vehicle->photo_path) {
            Storage::disk('public')->delete($vehicle->photo_path);
        }

        $vehicle->delete();

        return redirect()->route('vehicles.index')->with('success', 'Kendaraan berhasil dihapus.');
    }
}

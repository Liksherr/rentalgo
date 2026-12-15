<?php

namespace App\Http\Controllers;

use App\Http\Requests\RentalRequest;
use App\Models\Rental;
use App\Models\Vehicle;
use App\Services\RentalBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RentalController extends Controller
{
    public function __construct(private readonly RentalBookingService $bookingService) {}

    public function index(Request $request): View
    {
        $rentals = Rental::query()
            ->with(['vehicle.category', 'user', 'payments'])
            ->when(! $request->user()->hasRole('admin', 'staff'), fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('rentals.index', compact('rentals'));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->hasRole('customer'), 403);

        return view('rentals.form', [
            'vehicles' => Vehicle::with('category')->where('status', '!=', 'maintenance')->orderBy('brand')->get(),
        ]);
    }

    public function store(RentalRequest $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('customer'), 403);
        $documentPaths = [];

        try {
            $documentPaths['identity_document_path'] = $request->file('identity_document')->store('rental-documents', 'local');
            $documentPaths['license_document_path'] = $request->file('license_document')->store('rental-documents', 'local');
            $rental = $this->bookingService->book(
                $request->user(),
                Vehicle::findOrFail($request->integer('vehicle_id')),
                $request->string('starts_on')->toString(),
                $request->string('ends_on')->toString(),
                $documentPaths,
            );
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete(array_values($documentPaths));
            throw $exception;
        }

        return redirect()->route('rentals.show', $rental)->with('success', 'Permohonan rental berhasil dibuat. Silakan unggah bukti pembayaran.');
    }

    public function show(Request $request, Rental $rental): View
    {
        $this->authorizeRental($request, $rental);
        $rental->load(['vehicle.category', 'user', 'payments.verifier', 'vehicleReturn.inspector']);

        return view('rentals.show', compact('rental'));
    }

    public function edit(Request $request, Rental $rental): View
    {
        abort_unless($request->user()->hasRole('admin', 'staff'), 403);
        abort_unless(in_array($rental->status, ['pending', 'confirmed'], true), 409);
        $rental->load(['vehicle', 'user']);

        return view('rentals.edit', compact('rental'));
    }

    public function update(RentalRequest $request, Rental $rental): RedirectResponse
    {
        $user = $request->user();
        $status = $request->validated('status');

        if ($user->hasRole('admin', 'staff')) {
            $allowedTransitions = match ($rental->status) {
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['ongoing', 'cancelled'],
                default => [],
            };
            abort_unless(in_array($status, $allowedTransitions, true), 409);
        } else {
            abort_unless($rental->user_id === $user->id && $rental->status === 'pending' && $status === 'cancelled', 403);
        }

        $rental->update(['status' => $status]);
        $this->bookingService->syncVehicleStatus($rental->vehicle);

        return redirect()->route('rentals.show', $rental)->with('success', 'Status rental berhasil diperbarui.');
    }

    public function destroy(Request $request, Rental $rental): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin') || (
            $rental->user_id === $request->user()->id && $rental->status === 'pending'
        ), 403);
        abort_if(in_array($rental->status, ['confirmed', 'ongoing'], true), 409);

        $vehicle = $rental->vehicle;
        foreach ([$rental->identity_document_path, $rental->license_document_path] as $path) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
        }
        foreach ($rental->payments()->whereNotNull('proof_path')->pluck('proof_path') as $path) {
            Storage::disk('local')->delete($path);
        }

        $rental->delete();
        $this->bookingService->syncVehicleStatus($vehicle);

        return redirect()->route('rentals.index')->with('success', 'Rental berhasil dihapus.');
    }

    private function authorizeRental(Request $request, Rental $rental): void
    {
        abort_unless($request->user()->hasRole('admin', 'staff') || $rental->user_id === $request->user()->id, 403);
    }
}

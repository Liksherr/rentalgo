<?php

namespace App\Http\Controllers;

use App\Models\Rental;
use App\Models\VehicleReturn;
use App\Services\RentalBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VehicleReturnController extends Controller
{
    public function store(Request $request, Rental $rental, RentalBookingService $bookingService): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'staff'), 403);
        abort_unless($rental->status === 'ongoing' && ! $rental->vehicleReturn()->exists(), 409);

        $data = $request->validate([
            'returned_at' => ['required', 'date', 'before_or_equal:now'],
            'condition' => ['required', 'in:good,minor_damage,major_damage'],
            'damage_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $returnedAt = now()->parse($data['returned_at']);
        $lateDays = max(0, (int) $rental->ends_on->startOfDay()->diffInDays($returnedAt->startOfDay(), false));
        $lateFee = $lateDays * (float) $rental->daily_rate;
        $damageFee = (float) ($data['damage_fee'] ?? 0);

        DB::transaction(function () use ($rental, $data, $returnedAt, $lateFee, $damageFee, $request, $bookingService): void {
            VehicleReturn::create([
                'rental_id' => $rental->id,
                'inspected_by' => $request->user()->id,
                'returned_at' => $returnedAt,
                'condition' => $data['condition'],
                'late_fee' => $lateFee,
                'damage_fee' => $damageFee,
                'notes' => $data['notes'] ?? null,
            ]);
            $rental->update([
                'status' => 'completed',
                'total_amount' => (float) $rental->total_amount + $lateFee + $damageFee,
            ]);
            $bookingService->syncVehicleStatus($rental->vehicle);
        });

        return redirect()->route('rentals.show', $rental)->with('success', 'Pengembalian berhasil dicatat.');
    }
}

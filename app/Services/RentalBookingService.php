<?php

namespace App\Services;

use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RentalBookingService
{
    private const BLOCKING_STATUSES = ['pending', 'confirmed', 'ongoing'];

    public function estimate(Vehicle $vehicle, string $startsOn, string $endsOn): array
    {
        $start = CarbonImmutable::parse($startsOn)->startOfDay();
        $end = CarbonImmutable::parse($endsOn)->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'ends_on' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            ]);
        }

        $days = max(1, (int) $start->diffInDays($end));

        return [
            'days' => $days,
            'daily_rate' => (float) $vehicle->daily_rate,
            'total' => round($days * (float) $vehicle->daily_rate, 2),
        ];
    }

    public function isAvailable(Vehicle $vehicle, string $startsOn, string $endsOn, ?int $ignoreRentalId = null): bool
    {
        if ($vehicle->status === 'maintenance') {
            return false;
        }

        return ! $vehicle->rentals()
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->when($ignoreRentalId, fn ($query) => $query->whereKeyNot($ignoreRentalId))
            ->whereDate('starts_on', '<=', $endsOn)
            ->whereDate('ends_on', '>=', $startsOn)
            ->exists();
    }

    public function book(User $user, Vehicle $vehicle, string $startsOn, string $endsOn, array $documents = []): Rental
    {
        return DB::transaction(function () use ($user, $vehicle, $startsOn, $endsOn, $documents): Rental {
            $lockedVehicle = Vehicle::query()->lockForUpdate()->findOrFail($vehicle->id);

            if (! $this->isAvailable($lockedVehicle, $startsOn, $endsOn)) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'Kendaraan tidak tersedia pada rentang tanggal tersebut.',
                ]);
            }

            $estimate = $this->estimate($lockedVehicle, $startsOn, $endsOn);
            $rental = Rental::create([
                'booking_code' => 'RG-'.strtoupper(bin2hex(random_bytes(5))),
                'user_id' => $user->id,
                'vehicle_id' => $lockedVehicle->id,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'rental_days' => $estimate['days'],
                'daily_rate' => $estimate['daily_rate'],
                'total_amount' => $estimate['total'],
                'status' => 'pending',
                ...$documents,
            ]);

            $this->syncVehicleStatus($lockedVehicle);

            return $rental;
        });
    }

    public function syncVehicleStatus(Vehicle $vehicle): void
    {
        if ($vehicle->status === 'maintenance') {
            return;
        }

        $hasOngoingRental = $vehicle->rentals()->where('status', 'ongoing')->exists();
        $hasReservation = $vehicle->rentals()->whereIn('status', ['pending', 'confirmed'])->exists();
        $status = $hasOngoingRental ? 'rented' : ($hasReservation ? 'reserved' : 'available');

        if ($vehicle->status !== $status) {
            $vehicle->update(['status' => $status]);
        }
    }
}

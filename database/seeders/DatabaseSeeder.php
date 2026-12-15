<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\VehicleReturn;
use App\Services\RentalBookingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@rentalgo.test'],
            ['name' => 'Admin RentalGo', 'password' => Hash::make('password'), 'role' => 'admin'],
        );
        $staff = User::updateOrCreate(
            ['email' => 'staff@rentalgo.test'],
            ['name' => 'Petugas RentalGo', 'password' => Hash::make('password'), 'role' => 'staff'],
        );
        $customer = User::updateOrCreate(
            ['email' => 'customer@rentalgo.test'],
            ['name' => 'Pelanggan RentalGo', 'password' => Hash::make('password'), 'role' => 'customer'],
        );

        $car = VehicleCategory::firstOrCreate(
            ['slug' => 'mobil'],
            ['name' => 'Mobil', 'description' => 'Kendaraan roda empat untuk perjalanan keluarga atau bisnis.'],
        );
        $motorcycle = VehicleCategory::firstOrCreate(
            ['slug' => 'motor'],
            ['name' => 'Motor', 'description' => 'Kendaraan roda dua yang praktis untuk perjalanan harian.'],
        );

        $vehicles = collect([
            ['plate_number' => 'B 1234 RGO', 'brand' => 'Toyota', 'model' => 'Avanza', 'year' => 2023, 'seats' => 7, 'daily_rate' => 450000, 'category' => $car],
            ['plate_number' => 'B 5678 RGO', 'brand' => 'Honda', 'model' => 'Brio', 'year' => 2022, 'seats' => 5, 'daily_rate' => 350000, 'category' => $car],
            ['plate_number' => 'D 4321 RGO', 'brand' => 'Honda', 'model' => 'Vario 160', 'year' => 2024, 'seats' => 2, 'daily_rate' => 125000, 'category' => $motorcycle],
            ['plate_number' => 'F 8765 RGO', 'brand' => 'Yamaha', 'model' => 'NMAX', 'year' => 2023, 'seats' => 2, 'daily_rate' => 150000, 'category' => $motorcycle],
        ])->map(function (array $data): Vehicle {
            $category = $data['category'];
            unset($data['category']);

            return Vehicle::firstOrCreate(
                ['plate_number' => $data['plate_number']],
                [...$data, 'vehicle_category_id' => $category->id, 'status' => 'available'],
            );
        });

        $pending = $this->makeRental($customer, $vehicles[0], 'RG-DEMO-PENDING', now()->addDay(), now()->addDays(3), 'pending');
        $confirmed = $this->makeRental($customer, $vehicles[1], 'RG-DEMO-PAID', now()->addDays(5), now()->addDays(7), 'confirmed');
        $ongoing = $this->makeRental($customer, $vehicles[2], 'RG-DEMO-ONGOING', now()->subDay(), now()->addDay(), 'ongoing');
        $completed = $this->makeRental($customer, $vehicles[3], 'RG-DEMO-DONE', now()->subDays(6), now()->subDays(4), 'completed');

        Payment::firstOrCreate(
            ['rental_id' => $pending->id],
            ['method' => 'bank_transfer', 'amount' => $pending->total_amount, 'status' => 'pending'],
        );
        Payment::firstOrCreate(
            ['rental_id' => $confirmed->id],
            ['method' => 'bank_transfer', 'amount' => $confirmed->total_amount, 'status' => 'paid', 'verified_by' => $admin->id, 'paid_at' => now(), 'verified_at' => now()],
        );
        VehicleReturn::firstOrCreate(
            ['rental_id' => $completed->id],
            ['inspected_by' => $staff->id, 'returned_at' => now()->subDays(4), 'condition' => 'good', 'late_fee' => 0, 'damage_fee' => 0, 'notes' => 'Kendaraan kembali dalam kondisi baik.'],
        );

        $bookingService = app(RentalBookingService::class);
        foreach ($vehicles as $vehicle) {
            $bookingService->syncVehicleStatus($vehicle->fresh());
        }
    }

    private function makeRental(User $user, Vehicle $vehicle, string $code, $startsOn, $endsOn, string $status): Rental
    {
        $days = max(1, (int) $startsOn->diffInDays($endsOn));

        return Rental::firstOrCreate(
            ['booking_code' => $code],
            [
                'user_id' => $user->id,
                'vehicle_id' => $vehicle->id,
                'starts_on' => $startsOn->toDateString(),
                'ends_on' => $endsOn->toDateString(),
                'rental_days' => $days,
                'daily_rate' => $vehicle->daily_rate,
                'total_amount' => $days * (float) $vehicle->daily_rate,
                'status' => $status,
            ],
        );
    }
}

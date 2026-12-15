<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\RentalBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RentalBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_calculates_cost_and_updates_vehicle_availability(): void
    {
        $user = User::factory()->create();
        $vehicle = Vehicle::factory()->for(VehicleCategory::factory(), 'category')->create();
        $startsOn = now()->addDays(3)->toDateString();
        $endsOn = now()->addDays(5)->toDateString();

        $rental = app(RentalBookingService::class)->book($user, $vehicle, $startsOn, $endsOn);

        $this->assertSame(2, $rental->rental_days);
        $this->assertEquals((float) $vehicle->daily_rate * 2, (float) $rental->total_amount);
        $this->assertSame('reserved', $vehicle->fresh()->status);
    }

    public function test_active_booking_blocks_overlapping_dates_but_not_later_dates(): void
    {
        $user = User::factory()->create();
        $vehicle = Vehicle::factory()->for(VehicleCategory::factory(), 'category')->create();
        $startsOn = now()->addDays(3)->toDateString();
        $endsOn = now()->addDays(5)->toDateString();
        $service = app(RentalBookingService::class);
        $service->book($user, $vehicle, $startsOn, $endsOn);

        $this->assertFalse($service->isAvailable($vehicle, now()->addDays(4)->toDateString(), now()->addDays(6)->toDateString()));
        $this->assertTrue($service->isAvailable($vehicle, now()->addDays(6)->toDateString(), now()->addDays(8)->toDateString()));
    }

    public function test_customers_cannot_view_another_customers_rental(): void
    {
        $owner = User::factory()->create();
        $anotherCustomer = User::factory()->create();
        $vehicle = Vehicle::factory()->for(VehicleCategory::factory(), 'category')->create();
        $rental = app(RentalBookingService::class)->book(
            $owner,
            $vehicle,
            now()->addDays(3)->toDateString(),
            now()->addDays(4)->toDateString(),
        );

        $this->actingAs($anotherCustomer)
            ->get(route('rentals.show', $rental))
            ->assertForbidden();
    }

    public function test_vehicle_catalog_renders_for_visitors_and_customers(): void
    {
        $category = VehicleCategory::factory()->create();
        Vehicle::factory()->for($category, 'category')->create();

        $this->get(route('vehicles.index'))->assertOk();

        $customer = User::factory()->create();
        $this->actingAs($customer)->get(route('rentals.create'))->assertOk();
    }

    public function test_admin_can_create_and_update_vehicle_and_staff_can_set_maintenance(): void
    {
        $category = VehicleCategory::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $data = [
            'vehicle_category_id' => $category->id,
            'plate_number' => 'B 1234 WEB',
            'brand' => 'Honda',
            'model' => 'Brio',
            'year' => 2023,
            'seats' => 5,
            'daily_rate' => 300000,
            'status' => 'available',
        ];

        $this->actingAs($admin)->get(route('vehicles.create'))->assertOk();
        $this->actingAs($admin)->post(route('vehicles.store'), $data)->assertSessionHasNoErrors();
        $vehicle = Vehicle::where('plate_number', 'B 1234 WEB')->firstOrFail();
        $this->assertSame('Honda', $vehicle->brand);

        $this->actingAs($admin)->put(route('vehicles.update', $vehicle), [...$data, 'model' => 'Brio Updated'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Brio Updated', $vehicle->fresh()->model);

        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff)->patch(route('vehicles.status', $vehicle), ['status' => 'maintenance'])
            ->assertSessionHasNoErrors();
        $this->assertSame('maintenance', $vehicle->fresh()->status);
    }

    public function test_admin_can_upload_vehicle_photo_and_catalog_displays_it(): void
    {
        Storage::fake('public');

        $category = VehicleCategory::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('vehicles.store'), [
                'vehicle_category_id' => $category->id,
                'plate_number' => 'B 5678 WEB',
                'brand' => 'Toyota',
                'model' => 'Avanza',
                'year' => 2024,
                'seats' => 7,
                'daily_rate' => 450000,
                'status' => 'available',
                'photo' => UploadedFile::fake()->image('avanza.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $vehicle = Vehicle::where('plate_number', 'B 5678 WEB')->firstOrFail();
        $this->assertNotNull($vehicle->photo_path);
        Storage::disk('public')->assertExists($vehicle->photo_path);

        $photoUrl = asset('storage/'.$vehicle->photo_path);
        $this->get(route('vehicles.index'))->assertOk()->assertSee($photoUrl, false);
        $this->actingAs($admin)
            ->get(route('vehicles.edit', $vehicle))
            ->assertOk()
            ->assertSee($photoUrl, false);
    }

    public function test_staff_return_inspection_calculates_late_fee_and_releases_vehicle(): void
    {
        $customer = User::factory()->create();
        $staff = User::factory()->create(['role' => 'staff']);
        $vehicle = Vehicle::factory()->for(VehicleCategory::factory(), 'category')->create();
        $service = app(RentalBookingService::class);
        $rental = $service->book(
            $customer,
            $vehicle,
            now()->subDays(5)->toDateString(),
            now()->subDays(2)->toDateString(),
        );
        $rental->update(['status' => 'ongoing']);
        $service->syncVehicleStatus($vehicle);

        $this->actingAs($staff)
            ->put(route('rentals.update', $rental), ['status' => 'cancelled'])
            ->assertStatus(409);

        $this->actingAs($staff)
            ->post(route('rentals.return', $rental), [
                'returned_at' => now()->subMinute()->format('Y-m-d H:i:s'),
                'condition' => 'good',
                'damage_fee' => 0,
            ])
            ->assertRedirect(route('rentals.show', $rental));

        $rental->refresh();
        $this->assertSame('completed', $rental->status);
        $this->assertEquals((float) $vehicle->daily_rate * 2, (float) $rental->vehicleReturn->late_fee);
        $this->assertSame('available', $vehicle->fresh()->status);
    }
}

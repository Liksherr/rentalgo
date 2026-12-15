<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_and_estimate_endpoints_return_consistent_json(): void
    {
        $category = VehicleCategory::factory()->create();
        $vehicle = Vehicle::factory()->for($category, 'category')->create(['daily_rate' => 250000]);
        $startsOn = now()->addDays(3)->toDateString();
        $endsOn = now()->addDays(5)->toDateString();

        $this->getJson('/api/v1/vehicles')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'message', 'data', 'meta']);

        $this->getJson('/api/v1/vehicles/estimate?'.http_build_query([
            'vehicle_id' => $vehicle->id,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
        ]))
            ->assertOk()
            ->assertJsonPath('data.days', 2)
            ->assertJsonPath('data.total', 500000);

        $this->getJson('/api/v1/vehicles/availability?'.http_build_query([
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
        ]))->assertOk()->assertJsonPath('data.0.id', $vehicle->id);
    }

    public function test_admin_sanctum_token_can_create_update_and_delete_a_vehicle(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = VehicleCategory::factory()->create();
        $tokenResponse = $this->postJson('/api/v1/tokens', [
            'email' => $admin->email,
            'password' => 'password',
            'device_name' => 'feature-test',
        ])->assertOk()->assertJsonPath('success', true);
        $token = $tokenResponse->json('data.token');
        $vehicleData = [
            'vehicle_category_id' => $category->id,
            'plate_number' => 'B 1234 API',
            'brand' => 'Toyota',
            'model' => 'Avanza',
            'year' => 2024,
            'seats' => 7,
            'daily_rate' => 450000,
            'status' => 'available',
        ];

        $created = $this->withToken($token)->postJson('/api/v1/vehicles', $vehicleData)
            ->assertCreated()
            ->assertJsonPath('success', true);
        $vehicleId = $created->json('data.id');

        $this->withToken($token)->putJson('/api/v1/vehicles/'.$vehicleId, [
            ...$vehicleData,
            'model' => 'Avanza Updated',
        ])->assertOk()->assertJsonPath('data.model', 'Avanza Updated');

        $this->withToken($token)->deleteJson('/api/v1/vehicles/'.$vehicleId)
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_non_admin_api_token_cannot_write_vehicles(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $token = $customer->createToken('customer-test')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/vehicles', [])->assertForbidden();
    }
}

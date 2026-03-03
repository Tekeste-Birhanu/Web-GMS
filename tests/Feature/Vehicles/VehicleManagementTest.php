<?php

namespace Tests\Feature\Vehicles;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_vehicle(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this
            ->actingAs($customer)
            ->post(route('vehicles.store'), [
                'plate_number' => 'AA-12345',
                'make' => 'Toyota',
                'model' => 'Corolla',
                'year' => 2018,
                'notes' => 'Family car',
            ]);

        $response->assertRedirect(route('vehicles.index'));

        $this->assertDatabaseHas('vehicles', [
            'user_id' => $customer->id,
            'plate_number' => 'AA-12345',
            'make' => 'Toyota',
            'model' => 'Corolla',
        ]);
    }

    public function test_customer_cannot_edit_other_customers_vehicle(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $vehicle = Vehicle::query()->create([
            'user_id' => $customerA->id,
            'plate_number' => 'BB-12345',
            'make' => 'Nissan',
            'model' => 'Sunny',
        ]);

        $this->actingAs($customerB)
            ->get(route('vehicles.edit', $vehicle))
            ->assertForbidden();

        $this->actingAs($customerB)
            ->patch(route('vehicles.update', $vehicle), [
                'plate_number' => 'BB-99999',
                'make' => 'Nissan',
                'model' => 'Sunny',
            ])
            ->assertForbidden();
    }

    public function test_customer_cannot_delete_vehicle_linked_to_service_requests(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $vehicle = Vehicle::query()->create([
            'user_id' => $customer->id,
            'plate_number' => 'CC-12345',
            'make' => 'Hyundai',
            'model' => 'Elantra',
        ]);

        \App\Models\ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'source' => 'online',
            'status' => 'pending',
            'vehicle_plate' => $vehicle->plate_number,
            'vehicle_model' => $vehicle->make.' '.$vehicle->model,
            'issue_description' => 'Linked request',
        ]);

        $response = $this
            ->actingAs($customer)
            ->from(route('vehicles.index'))
            ->delete(route('vehicles.destroy', $vehicle));

        $response->assertRedirect(route('vehicles.index'));
        $response->assertSessionHasErrors('vehicle');

        $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id]);
    }
}

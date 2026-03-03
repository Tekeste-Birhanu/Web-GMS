<?php

namespace Tests\Feature\ServiceRequests;

use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\ServiceRequestUpdatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ServiceRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_service_request_and_staff_are_notified(): void
    {
        Notification::fake();

        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $receptionist = User::factory()->create(['role' => 'receptionist']);

        $vehicle = Vehicle::query()->create([
            'user_id' => $customer->id,
            'plate_number' => 'A12345',
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2018,
        ]);

        $response = $this
            ->actingAs($customer)
            ->post(route('service-requests.store'), [
                'vehicle_id' => $vehicle->id,
                'issue_description' => 'Engine making unusual noise',
            ]);

        $serviceRequest = ServiceRequest::query()->first();

        $response->assertRedirect(route('service-requests.show', $serviceRequest));

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'vehicle_id' => $vehicle->id,
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'pending',
            'vehicle_plate' => 'A12345',
        ]);

        Notification::assertSentTo($admin, ServiceRequestUpdatedNotification::class);
        Notification::assertSentTo($receptionist, ServiceRequestUpdatedNotification::class);
    }

    public function test_customer_cannot_create_request_with_other_customers_vehicle(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $vehicle = Vehicle::query()->create([
            'user_id' => $customerA->id,
            'plate_number' => 'X12345',
            'make' => 'Suzuki',
            'model' => 'Swift',
        ]);

        $response = $this
            ->actingAs($customerB)
            ->from(route('service-requests.create'))
            ->post(route('service-requests.store'), [
                'vehicle_id' => $vehicle->id,
                'issue_description' => 'Unauthorized vehicle test',
            ]);

        $response->assertRedirect(route('service-requests.create'));
        $response->assertSessionHasErrors('vehicle_id');
        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_receptionist_can_create_walk_in_request_for_new_customer(): void
    {
        Notification::fake();

        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this
            ->actingAs($receptionist)
            ->post(route('service-requests.store'), [
                'new_customer_name' => 'Walk In Customer',
                'new_customer_phone' => '0911556677',
                'new_customer_email' => 'walkin@example.com',
                'new_customer_address' => 'Addis Ababa, Piassa',
                'source' => 'walk_in',
                'vehicle_plate' => 'W12345',
                'vehicle_model' => 'Nissan Sunny 2015',
                'issue_description' => 'Engine overheating',
            ]);

        $customer = User::query()->where('email', 'walkin@example.com')->first();

        $this->assertNotNull($customer);
        $this->assertSame('customer', $customer->role);
        $this->assertSame('+251911556677', $customer->phone);

        $serviceRequest = ServiceRequest::query()->first();

        $response->assertRedirect(route('service-requests.show', $serviceRequest));

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'source' => 'walk_in',
            'status' => 'pending',
            'vehicle_plate' => 'W12345',
        ]);

        Notification::assertSentTo($admin, ServiceRequestUpdatedNotification::class);
        Notification::assertNotSentTo($receptionist, ServiceRequestUpdatedNotification::class);
    }

    public function test_customer_can_cancel_own_pending_request(): void
    {
        Notification::fake();

        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $receptionist = User::factory()->create(['role' => 'receptionist']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'pending',
            'vehicle_plate' => 'E45000',
            'vehicle_model' => 'Corolla',
            'issue_description' => 'Starter issue',
        ]);

        $response = $this
            ->actingAs($customer)
            ->from(route('service-requests.show', $serviceRequest))
            ->patch(route('service-requests.cancel', $serviceRequest), [
                'cancel_note' => 'No longer needed',
            ]);

        $response->assertRedirect(route('service-requests.show', $serviceRequest));
        $response->assertSessionHas('status', 'request-cancelled');

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'cancelled',
        ]);

        $this->assertDatabaseHas('service_request_histories', [
            'service_request_id' => $serviceRequest->id,
            'action' => 'cancelled',
            'from_status' => 'pending',
            'to_status' => 'cancelled',
        ]);

        Notification::assertSentTo($admin, ServiceRequestUpdatedNotification::class);
        Notification::assertSentTo($receptionist, ServiceRequestUpdatedNotification::class);
    }

    public function test_customer_cannot_cancel_non_pending_request(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'assigned',
            'vehicle_plate' => 'E99999',
            'vehicle_model' => 'Corolla',
            'issue_description' => 'Assigned already',
        ]);

        $response = $this
            ->actingAs($customer)
            ->from(route('service-requests.show', $serviceRequest))
            ->patch(route('service-requests.cancel', $serviceRequest));

        $response->assertRedirect(route('service-requests.show', $serviceRequest));
        $response->assertSessionHasErrors('cancel');

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'assigned',
        ]);
    }

    public function test_receptionist_can_assign_mechanic_and_mechanic_can_update_status(): void
    {
        Notification::fake();

        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'source' => 'walk_in',
            'status' => 'pending',
            'vehicle_plate' => 'B99887',
            'vehicle_model' => 'Hilux',
            'issue_description' => 'Brake issue',
        ]);

        $assignResponse = $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.assign', $serviceRequest), [
                'assigned_mechanic_id' => $mechanic->id,
            ]);

        $assignResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'assigned_mechanic_id' => $mechanic->id,
            'status' => 'assigned',
        ]);

        Notification::assertSentTo($mechanic, ServiceRequestUpdatedNotification::class);
        Notification::assertSentTo($customer, ServiceRequestUpdatedNotification::class);

        $this
            ->actingAs($mechanic)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'in_progress',
                'note' => 'Started diagnosis',
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($mechanic)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'completed',
                'note' => 'Repair completed',
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'closed',
                'note' => 'Customer notified for manual payment',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'closed',
        ]);

        Notification::assertSentTo($customer, ServiceRequestUpdatedNotification::class);
    }

    public function test_customer_cannot_view_other_customer_request(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customerA->id,
            'created_by' => $customerA->id,
            'source' => 'online',
            'status' => 'pending',
            'vehicle_plate' => 'C11111',
            'vehicle_model' => 'Yaris',
            'issue_description' => 'Oil change',
        ]);

        $this
            ->actingAs($customerB)
            ->get(route('service-requests.show', $serviceRequest))
            ->assertForbidden();
    }
}

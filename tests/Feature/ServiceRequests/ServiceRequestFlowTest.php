<?php

namespace Tests\Feature\ServiceRequests;

use App\Models\ServiceRequest;
use App\Models\User;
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

        $response = $this
            ->actingAs($customer)
            ->post(route('service-requests.store'), [
                'vehicle_plate' => 'A12345',
                'vehicle_model' => 'Toyota Corolla',
                'priority' => 'medium',
                'issue_description' => 'Engine making unusual noise',
            ]);

        $serviceRequest = ServiceRequest::query()->first();

        $response->assertRedirect(route('service-requests.show', $serviceRequest));

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'pending',
        ]);

        Notification::assertSentTo($admin, ServiceRequestUpdatedNotification::class);
        Notification::assertSentTo($receptionist, ServiceRequestUpdatedNotification::class);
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
            'priority' => 'high',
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
            'priority' => 'low',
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

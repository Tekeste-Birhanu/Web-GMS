<?php

namespace Tests\Feature\ServiceRequests;

use App\Models\Part;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\CustomerAccountActivationNotification;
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
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $chief = User::factory()->create(['role' => 'chief_mechanic']);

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

        Notification::assertSentTo($receptionist, ServiceRequestUpdatedNotification::class);
        Notification::assertSentTo($chief, ServiceRequestUpdatedNotification::class);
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

    public function test_customer_cannot_create_duplicate_active_request_for_same_vehicle(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $vehicle = Vehicle::query()->create([
            'user_id' => $customer->id,
            'plate_number' => 'DUP-1000',
            'make' => 'Toyota',
            'model' => 'Yaris',
        ]);

        ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'source' => 'online',
            'status' => 'in_progress',
            'vehicle_plate' => 'DUP-1000',
            'vehicle_model' => 'Toyota Yaris',
            'issue_description' => 'Existing active request',
        ]);

        $response = $this
            ->actingAs($customer)
            ->from(route('service-requests.create'))
            ->post(route('service-requests.store'), [
                'vehicle_id' => $vehicle->id,
                'issue_description' => 'Second request while first is active',
            ]);

        $response->assertRedirect(route('service-requests.create'));
        $response->assertSessionHasErrors('vehicle_id');
        $this->assertDatabaseCount('service_requests', 1);
    }

    public function test_receptionist_can_create_walk_in_request_for_new_customer_and_forward_to_chief(): void
    {
        Notification::fake();

        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $chief = User::factory()->create(['role' => 'chief_mechanic']);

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
        $response->assertSessionHas('activation_email_notice', 'sent');
        $response->assertSessionHas('activation_email_address', 'walkin@example.com');

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'source' => 'walk_in',
            'status' => 'pending',
            'vehicle_plate' => 'W12345',
        ]);

        $this->assertDatabaseHas('service_request_histories', [
            'service_request_id' => $serviceRequest->id,
            'action' => 'forwarded',
            'from_status' => 'pending',
            'to_status' => 'pending',
            'note' => 'Forwarded to chief mechanic for assignment',
        ]);

        Notification::assertSentTo($chief, ServiceRequestUpdatedNotification::class);
        Notification::assertNotSentTo($receptionist, ServiceRequestUpdatedNotification::class);
        Notification::assertSentTo($customer, CustomerAccountActivationNotification::class);
    }

    public function test_chief_mechanic_can_assign_mechanic_and_gets_progress_notifications(): void
    {
        Notification::fake();

        $chief = User::factory()->create(['role' => 'chief_mechanic']);
        $customer = User::factory()->create(['role' => 'customer']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $chief->id,
            'source' => 'walk_in',
            'status' => 'pending',
            'vehicle_plate' => 'CH5533',
            'vehicle_model' => 'Corolla',
            'issue_description' => 'Brake issue',
        ]);

        $assignResponse = $this
            ->actingAs($chief)
            ->patch(route('service-requests.assign', $serviceRequest), [
                'assigned_mechanic_id' => $mechanic->id,
            ]);

        $assignResponse->assertSessionHasNoErrors();

        $this->actingAs($mechanic)->patch(route('service-requests.update-status', $serviceRequest), [
            'status' => 'in_progress',
            'note' => 'Diagnosis started',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($chief, ServiceRequestUpdatedNotification::class);
    }

    public function test_chief_mechanic_can_be_assigned_and_update_assigned_task(): void
    {
        Notification::fake();

        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);
        $chief = User::factory()->create(['role' => 'chief_mechanic']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'source' => 'walk_in',
            'status' => 'pending',
            'vehicle_plate' => 'CH9000',
            'vehicle_model' => 'Civic',
            'issue_description' => 'Transmission check',
        ]);

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.assign', $serviceRequest), [
                'assigned_mechanic_id' => $chief->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'assigned_mechanic_id' => $chief->id,
            'status' => 'assigned',
        ]);

        $this
            ->actingAs($chief)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'in_progress',
                'note' => 'Chief started diagnosis',
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($chief)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'pending_approval',
                'note' => 'Chief submitted completion for approval',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_customer_can_cancel_own_pending_request_and_chief_is_notified(): void
    {
        Notification::fake();

        $customer = User::factory()->create(['role' => 'customer']);
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $chief = User::factory()->create(['role' => 'chief_mechanic']);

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

        Notification::assertSentTo($receptionist, ServiceRequestUpdatedNotification::class);
        Notification::assertSentTo($chief, ServiceRequestUpdatedNotification::class);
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
        $response->assertSessionHasErrors([
            'cancel' => 'Request can only be canceled while pending or awaiting drop-off. Current status: Assigned.',
        ]);

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'assigned',
        ]);
    }

    public function test_receptionist_can_assign_mechanic_and_forward_to_chief_and_mechanic(): void
    {
        Notification::fake();

        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);
        $chief = User::factory()->create(['role' => 'chief_mechanic']);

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
        Notification::assertSentTo($chief, ServiceRequestUpdatedNotification::class);

        $this->assertDatabaseHas('service_request_histories', [
            'service_request_id' => $serviceRequest->id,
            'action' => 'forwarded',
            'to_status' => 'assigned',
        ]);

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
                'status' => 'pending_approval',
                'note' => 'Repair submitted for approval',
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'approved',
                'note' => 'Approved and ready for billing',
                'labor_amount' => 700,
                'other_charges' => 100,
                'invoice_notes' => 'Labor approved by receptionist',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'approved',
        ]);

        $this->assertDatabaseHas('invoices', [
            'service_request_id' => $serviceRequest->id,
            'status' => 'issued',
            'labor_amount' => '700.00',
            'other_charges' => '100.00',
            'total_amount' => '800.00',
        ]);

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.invoice.pay', $serviceRequest), [
                'payment_method' => 'cash',
                'payment_reference' => 'TEST-REF-1',
            ])
            ->assertSessionHasNoErrors();

        $paidInvoice = $serviceRequest->fresh()->invoice;
        $this->assertNotNull($paidInvoice);
        $this->assertSame('paid', $paidInvoice->status);
        $this->assertNotNull($paidInvoice->receipt_number);
        $this->assertNotNull($paidInvoice->receipt_issued_at);

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'closed',
                'note' => 'Customer picked up vehicle',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'closed',
        ]);
    }

    public function test_receptionist_marks_vehicle_received_before_assigning_online_request(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'awaiting_dropoff',
            'vehicle_plate' => 'OD1234',
            'vehicle_model' => 'Yaris',
            'issue_description' => 'Test drop-off capture',
        ]);

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'vehicle_received',
                'note' => 'Vehicle arrived at garage',
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.assign', $serviceRequest), [
                'assigned_mechanic_id' => $mechanic->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'assigned',
            'assigned_mechanic_id' => $mechanic->id,
        ]);

        $this->assertNotNull($serviceRequest->fresh()->dropped_off_at);
    }

    public function test_receptionist_cannot_assign_online_pending_request_before_vehicle_received(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'pending',
            'vehicle_plate' => 'ONL-2000',
            'vehicle_model' => 'Yaris',
            'issue_description' => 'Online request awaiting dropoff',
        ]);

        $response = $this
            ->actingAs($receptionist)
            ->from(route('service-requests.show', $serviceRequest))
            ->patch(route('service-requests.assign', $serviceRequest), [
                'assigned_mechanic_id' => $mechanic->id,
            ]);

        $response->assertRedirect(route('service-requests.show', $serviceRequest));
        $response->assertSessionHasErrors([
            'assigned_mechanic_ids' => 'Notify the customer to bring the vehicle first.',
        ]);

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'pending',
            'assigned_mechanic_id' => null,
        ]);
    }

    public function test_assign_fails_when_lead_mechanic_is_not_in_assigned_team(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);
        $mechanicA = User::factory()->create(['role' => 'mechanic']);
        $mechanicB = User::factory()->create(['role' => 'mechanic']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'source' => 'walk_in',
            'status' => 'pending',
            'vehicle_plate' => 'TEAM-100',
            'vehicle_model' => 'Corolla',
            'issue_description' => 'Team validation test',
        ]);

        $response = $this
            ->actingAs($receptionist)
            ->from(route('service-requests.show', $serviceRequest))
            ->patch(route('service-requests.assign', $serviceRequest), [
                'assigned_mechanic_ids' => [$mechanicA->id],
                'lead_mechanic_id' => $mechanicB->id,
            ]);

        $response->assertRedirect(route('service-requests.show', $serviceRequest));
        $response->assertSessionHasErrors('lead_mechanic_id');

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'pending',
            'assigned_mechanic_id' => null,
        ]);
    }

    public function test_non_lead_assigned_mechanic_cannot_update_request_status(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);
        $leadMechanic = User::factory()->create(['role' => 'mechanic']);
        $secondMechanic = User::factory()->create(['role' => 'mechanic']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'source' => 'walk_in',
            'status' => 'pending',
            'vehicle_plate' => 'LEAD-500',
            'vehicle_model' => 'Hilux',
            'issue_description' => 'Lead mechanic guard',
        ]);

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.assign', $serviceRequest), [
                'assigned_mechanic_ids' => [$leadMechanic->id, $secondMechanic->id],
                'lead_mechanic_id' => $leadMechanic->id,
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($secondMechanic)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'in_progress',
                'note' => 'Trying to start as non-lead',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'assigned',
        ]);
    }

    public function test_assignment_and_status_update_are_audited(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'source' => 'walk_in',
            'status' => 'pending',
            'vehicle_plate' => 'AUD-700',
            'vehicle_model' => 'Accent',
            'issue_description' => 'Audit verification',
        ]);

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.assign', $serviceRequest), [
                'assigned_mechanic_id' => $mechanic->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'service_request.assigned',
            'auditable_type' => ServiceRequest::class,
            'auditable_id' => $serviceRequest->id,
            'actor_id' => $receptionist->id,
        ]);

        $this
            ->actingAs($mechanic)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'in_progress',
                'note' => 'Mechanic started work',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'service_request.status_updated',
            'auditable_type' => ServiceRequest::class,
            'auditable_id' => $serviceRequest->id,
            'actor_id' => $mechanic->id,
        ]);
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

    public function test_part_stock_is_adjusted_by_delta_on_pending_approval_resubmission(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);

        $part = Part::query()->create([
            'name' => 'Oil Filter',
            'category' => 'Engine',
            'sku' => 'ENG-10001',
            'unit' => 'pcs',
            'quantity_on_hand' => 10,
            'reorder_level' => 2,
            'unit_cost' => 120,
            'is_active' => true,
        ]);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'source' => 'walk_in',
            'status' => 'pending',
            'vehicle_plate' => 'DELTA-01',
            'vehicle_model' => 'Corolla',
            'issue_description' => 'Routine service',
        ]);

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.assign', $serviceRequest), [
                'assigned_mechanic_id' => $mechanic->id,
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($mechanic)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'in_progress',
                'note' => 'Work started',
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($mechanic)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'pending_approval',
                'note' => 'Initial submission',
                'part_usages' => [
                    ['part_id' => $part->id, 'quantity' => 2],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(8, $part->fresh()->quantity_on_hand);

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'changes_required',
                'note' => 'Please revise diagnosis note',
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($mechanic)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'in_progress',
                'note' => 'Resuming work',
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($mechanic)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'pending_approval',
                'note' => 'Resubmitted with same parts',
                'part_usages' => [
                    ['part_id' => $part->id, 'quantity' => 2],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(8, $part->fresh()->quantity_on_hand);

        $this
            ->actingAs($receptionist)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'changes_required',
                'note' => 'Reduce part quantity to actual usage',
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($mechanic)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'in_progress',
                'note' => 'Applying requested change',
            ])
            ->assertSessionHasNoErrors();

        $this
            ->actingAs($mechanic)
            ->patch(route('service-requests.update-status', $serviceRequest), [
                'status' => 'pending_approval',
                'note' => 'Resubmitted with corrected quantity',
                'part_usages' => [
                    ['part_id' => $part->id, 'quantity' => 1],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(9, $part->fresh()->quantity_on_hand);

        $this->assertDatabaseHas('part_service_request', [
            'service_request_id' => $serviceRequest->id,
            'part_id' => $part->id,
            'quantity_used' => 1,
        ]);
    }
}

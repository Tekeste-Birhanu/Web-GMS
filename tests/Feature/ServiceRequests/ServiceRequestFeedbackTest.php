<?php

namespace Tests\Feature\ServiceRequests;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceRequestFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_submit_feedback_on_closed_request(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $receptionist = User::factory()->create(['role' => 'receptionist', 'is_active' => true]);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'closed',
            'vehicle_plate' => 'AA-10001',
            'vehicle_model' => 'Toyota Yaris 2018',
            'issue_description' => 'Brake noise',
            'closed_at' => now(),
        ]);

        $response = $this
            ->actingAs($customer)
            ->from(route('service-requests.show', $serviceRequest))
            ->post(route('service-requests.feedback.submit', $serviceRequest), [
                'rating' => 5,
                'comment' => 'Great service and clear updates.',
            ]);

        $response->assertRedirect(route('service-requests.show', $serviceRequest));
        $response->assertSessionHas('status', 'feedback-submitted');

        $this->assertDatabaseHas('service_request_feedback', [
            'service_request_id' => $serviceRequest->id,
            'customer_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Great service and clear updates.',
        ]);

        $this->assertDatabaseHas('service_request_histories', [
            'service_request_id' => $serviceRequest->id,
            'action' => 'feedback-submitted',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'service_request.feedback_submitted',
            'auditable_id' => $serviceRequest->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $admin->id,
            'notifiable_type' => User::class,
        ]);

        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $receptionist->id,
            'notifiable_type' => User::class,
        ]);
    }

    public function test_customer_cannot_submit_feedback_before_request_is_closed(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'pending_approval',
            'vehicle_plate' => 'AA-10002',
            'vehicle_model' => 'Toyota Corolla 2019',
            'issue_description' => 'Oil leakage',
        ]);

        $response = $this
            ->actingAs($customer)
            ->from(route('service-requests.show', $serviceRequest))
            ->post(route('service-requests.feedback.submit', $serviceRequest), [
                'rating' => 4,
            ]);

        $response->assertRedirect(route('service-requests.show', $serviceRequest));
        $response->assertSessionHasErrors('feedback');

        $this->assertDatabaseCount('service_request_feedback', 0);
    }

    public function test_customer_cannot_submit_feedback_for_other_customer_request(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $owner->id,
            'created_by' => $owner->id,
            'source' => 'online',
            'status' => 'closed',
            'vehicle_plate' => 'AA-10003',
            'vehicle_model' => 'Suzuki Swift 2020',
            'issue_description' => 'Suspension issue',
            'closed_at' => now(),
        ]);

        $this
            ->actingAs($otherCustomer)
            ->post(route('service-requests.feedback.submit', $serviceRequest), [
                'rating' => 3,
                'comment' => 'Invalid access attempt',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('service_request_feedback', 0);
    }

    public function test_customer_feedback_update_sends_updated_notification_to_admin_with_testimonials_url(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $receptionist = User::factory()->create(['role' => 'receptionist', 'is_active' => true]);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'closed',
            'vehicle_plate' => 'AA-10004',
            'vehicle_model' => 'Mazda 3 2021',
            'issue_description' => 'Engine check light',
            'closed_at' => now(),
        ]);

        $this->actingAs($customer)->post(route('service-requests.feedback.submit', $serviceRequest), [
            'rating' => 4,
            'comment' => 'Initial feedback',
        ])->assertRedirect();

        $this->actingAs($customer)->post(route('service-requests.feedback.submit', $serviceRequest), [
            'rating' => 5,
            'comment' => 'Updated feedback after final check.',
        ])->assertRedirect();

        $adminNotification = $admin->notifications()
            ->where('data->key', 'service_request.feedback_updated')
            ->latest()
            ->first();

        $this->assertNotNull($adminNotification);
        $this->assertSame(route('admin.testimonials.index'), $adminNotification->data['url'] ?? null);
        $this->assertFalse(
            $receptionist->notifications()->where('data->key', 'service_request.feedback_updated')->exists()
        );
    }
}


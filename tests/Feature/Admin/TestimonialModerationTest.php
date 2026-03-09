<?php

namespace Tests\Feature\Admin;

use App\Models\ServiceRequest;
use App\Models\ServiceRequestFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestimonialModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_approve_and_remove_testimonial(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'closed',
            'vehicle_plate' => 'AA-44990',
            'vehicle_model' => 'Nissan Sunny 2016',
            'issue_description' => 'Engine check',
            'closed_at' => now(),
        ]);

        $feedback = ServiceRequestFeedback::query()->create([
            'service_request_id' => $serviceRequest->id,
            'customer_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Great customer handling and clear updates.',
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.testimonials.index'))
            ->patch(route('admin.testimonials.approve', $feedback))
            ->assertRedirect(route('admin.testimonials.index'))
            ->assertSessionHas('status', 'testimonial-approved');

        $this->assertDatabaseHas('service_request_feedback', [
            'id' => $feedback->id,
            'is_homepage_approved' => 1,
            'homepage_approved_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.testimonials.index'))
            ->patch(route('admin.testimonials.unapprove', $feedback))
            ->assertRedirect(route('admin.testimonials.index'))
            ->assertSessionHas('status', 'testimonial-removed');

        $this->assertDatabaseHas('service_request_feedback', [
            'id' => $feedback->id,
            'is_homepage_approved' => 0,
            'homepage_approved_by' => null,
        ]);
    }
}


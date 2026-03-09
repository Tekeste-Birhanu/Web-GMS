<?php

namespace Tests\Feature\Homepage;

use App\Http\Controllers\HomepageController;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\View\View;
use Tests\TestCase;

class HomepageTestimonialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_controller_passes_only_approved_testimonials_to_view(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'closed',
            'vehicle_plate' => 'AA-90901',
            'vehicle_model' => 'Toyota Corolla 2020',
            'issue_description' => 'Regular maintenance',
            'closed_at' => now(),
        ]);

        $approved = ServiceRequestFeedback::query()->create([
            'service_request_id' => $serviceRequest->id,
            'customer_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Excellent work and fast turnaround.',
            'submitted_at' => now(),
            'is_homepage_approved' => true,
            'homepage_approved_at' => now(),
        ]);

        $serviceRequestTwo = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'closed',
            'vehicle_plate' => 'AA-90902',
            'vehicle_model' => 'Suzuki Swift 2019',
            'issue_description' => 'Brake maintenance',
            'closed_at' => now(),
        ]);

        ServiceRequestFeedback::query()->create([
            'service_request_id' => $serviceRequestTwo->id,
            'customer_id' => $customer->id,
            'rating' => 4,
            'comment' => 'This one is not approved yet.',
            'submitted_at' => now(),
            'is_homepage_approved' => false,
        ]);

        $view = app(HomepageController::class)->__invoke();

        $this->assertInstanceOf(View::class, $view);
        $testimonials = $view->getData()['testimonials'];
        $this->assertCount(1, $testimonials);
        $this->assertSame($approved->id, $testimonials->first()->id);
    }
}

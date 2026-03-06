<?php

namespace Tests\Feature\Admin;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminServiceRequestAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_access_service_requests_module_routes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $customer->id,
            'source' => 'online',
            'status' => 'pending',
            'vehicle_plate' => 'ADM-0001',
            'vehicle_model' => 'Yaris',
            'issue_description' => 'Access check',
        ]);

        $this->actingAs($admin)->get(route('service-requests.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('service-requests.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('service-requests.show', $serviceRequest))->assertForbidden();
    }
}

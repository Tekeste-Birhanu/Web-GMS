<?php

namespace Tests\Feature\Dashboard;

use App\Models\Part;
use App\Models\PartRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_manager_can_open_dashboard_summary(): void
    {
        $inventoryManager = User::factory()->create(['role' => 'inventory_manager']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $inventoryManager->id,
            'assigned_mechanic_id' => $mechanic->id,
            'source' => 'walk_in',
            'status' => 'in_progress',
            'vehicle_plate' => 'DASH-1001',
            'vehicle_model' => 'Corolla',
            'issue_description' => 'Brake service',
        ]);

        $part = Part::query()->create([
            'name' => 'Brake Pad',
            'category' => 'Brake',
            'sku' => 'BRA-00001',
            'unit' => 'set',
            'quantity_on_hand' => 5,
            'reorder_level' => 3,
            'unit_cost' => 300,
            'is_active' => true,
        ]);

        PartRequest::query()->create([
            'service_request_id' => $serviceRequest->id,
            'part_id' => $part->id,
            'requested_by' => $mechanic->id,
            'quantity_requested' => 2,
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        $response = $this
            ->actingAs($inventoryManager)
            ->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Active Parts');
        $response->assertSee('Pending Part Requests');
        $response->assertSee('Issued Awaiting Mechanic Receipt');
    }
}


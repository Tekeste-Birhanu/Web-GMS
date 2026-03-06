<?php

namespace Tests\Feature\Inventory;

use App\Models\Part;
use App\Models\PartRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_manager_can_view_issued_requests_waiting_for_receipt(): void
    {
        $inventoryManager = User::factory()->create(['role' => 'inventory_manager']);
        $requestingMechanic = User::factory()->create(['role' => 'mechanic']);
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $inventoryManager->id,
            'assigned_mechanic_id' => $requestingMechanic->id,
            'source' => 'walk_in',
            'status' => 'in_progress',
            'vehicle_plate' => 'INV-1001',
            'vehicle_model' => 'Corolla',
            'issue_description' => 'Brake service',
        ]);

        $part = Part::query()->create([
            'name' => 'Brake Pad',
            'category' => 'Brake',
            'sku' => 'BRA-00001',
            'unit' => 'set',
            'quantity_on_hand' => 8,
            'reorder_level' => 2,
            'unit_cost' => 350,
            'is_active' => true,
        ]);

        PartRequest::query()->create([
            'service_request_id' => $serviceRequest->id,
            'part_id' => $part->id,
            'requested_by' => $requestingMechanic->id,
            'handled_by' => $inventoryManager->id,
            'quantity_requested' => 2,
            'quantity_issued' => 2,
            'status' => 'issued',
            'requested_at' => now()->subMinutes(20),
            'handled_at' => now()->subMinutes(10),
        ]);

        $response = $this
            ->actingAs($inventoryManager)
            ->get(route('inventory.index'));

        $response->assertOk();
        $response->assertSee('Issued Awaiting Mechanic Receipt');
        $response->assertSee((string) $serviceRequest->id);
        $response->assertSee($part->name);
    }
}

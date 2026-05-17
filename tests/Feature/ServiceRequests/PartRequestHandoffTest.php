<?php

namespace Tests\Feature\ServiceRequests;

use App\Models\Part;
use App\Models\PartRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\ServiceRequestUpdatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PartRequestHandoffTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_issue_requires_mechanic_receipt_confirmation(): void
    {
        Notification::fake();

        $inventoryManager = User::factory()->create(['role' => 'inventory_manager']);
        $chief = User::factory()->create(['role' => 'chief_mechanic']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $chief->id,
            'assigned_mechanic_id' => $mechanic->id,
            'source' => 'walk_in',
            'status' => 'in_progress',
            'vehicle_plate' => 'AA-7788',
            'vehicle_model' => 'Hilux',
            'issue_description' => 'Brake repair',
            'assigned_at' => now(),
            'started_at' => now(),
        ]);

        $serviceRequest->assignedMechanics()->attach([
            $mechanic->id => [
                'assigned_by' => $chief->id,
                'is_lead' => true,
                'assigned_at' => now(),
            ],
        ]);

        $part = Part::query()->create([
            'name' => 'Brake Pad Set',
            'category' => 'Brake',
            'sku' => 'BRA-00001',
            'unit' => 'set',
            'quantity_on_hand' => 12,
            'reorder_level' => 2,
            'unit_cost' => 450,
            'is_active' => true,
        ]);

        $this->actingAs($mechanic)->post(route('service-requests.part-requests.store', $serviceRequest), [
            'part_id' => $part->id,
            'quantity_requested' => 2,
            'note' => 'Front brake replacement',
        ])->assertSessionHas('status', 'part-requested');

        $partRequest = PartRequest::query()->firstOrFail();

        $this->actingAs($inventoryManager)->patch(route('inventory.part-requests.issue', $partRequest), [
            'quantity_issued' => 2,
            'decision_note' => 'Issued from counter',
        ])->assertSessionHas('status', 'part-issued');

        $partRequest->refresh();
        $part->refresh();

        $this->assertSame('issued', $partRequest->status);
        $this->assertSame(2, $partRequest->quantity_issued);
        $this->assertSame(10, $part->quantity_on_hand);
        $this->assertNull($partRequest->received_at);

        $this->actingAs($mechanic)->patch(route('service-requests.part-requests.receive', $partRequest), [
            'receipt_note' => 'Received from store room',
        ])->assertSessionHas('status', 'part-received');

        $partRequest->refresh();

        $this->assertSame('received', $partRequest->status);
        $this->assertSame($mechanic->id, $partRequest->received_by);
        $this->assertNotNull($partRequest->received_at);
        $this->assertSame('Received from store room', $partRequest->receipt_note);

        $this->assertDatabaseHas('service_request_histories', [
            'service_request_id' => $serviceRequest->id,
            'action' => 'part-received',
            'user_id' => $mechanic->id,
        ]);

        Notification::assertSentTo($inventoryManager, ServiceRequestUpdatedNotification::class);
    }

    public function test_inventory_cannot_issue_more_than_requested_or_available(): void
    {
        $inventoryManager = User::factory()->create(['role' => 'inventory_manager']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $mechanic->id,
            'assigned_mechanic_id' => $mechanic->id,
            'source' => 'walk_in',
            'status' => 'in_progress',
            'vehicle_plate' => 'INV-100',
            'vehicle_model' => 'Corolla',
            'issue_description' => 'Inventory test',
        ]);

        $serviceRequest->assignedMechanics()->attach([
            $mechanic->id => [
                'assigned_by' => $mechanic->id,
                'is_lead' => true,
                'assigned_at' => now(),
            ],
        ]);

        $part = Part::query()->create([
            'name' => 'Oil Filter',
            'category' => 'Engine',
            'sku' => 'ENG-00002',
            'unit' => 'pcs',
            'quantity_on_hand' => 2,
            'reorder_level' => 1,
            'unit_cost' => 120,
            'is_active' => true,
        ]);

        $this->actingAs($mechanic)->post(route('service-requests.part-requests.store', $serviceRequest), [
            'part_id' => $part->id,
            'quantity_requested' => 1,
        ])->assertSessionHas('status', 'part-requested');

        $partRequest = PartRequest::query()->firstOrFail();

        $this->actingAs($inventoryManager)
            ->from(route('inventory.requests'))
            ->patch(route('inventory.part-requests.issue', $partRequest), [
                'quantity_issued' => 2,
            ])
            ->assertSessionHasErrors('part_request');

        $this->actingAs($inventoryManager)
            ->from(route('inventory.requests'))
            ->patch(route('inventory.part-requests.issue', $partRequest), [
                'quantity_issued' => 3,
            ])
            ->assertSessionHasErrors('part_request');

        $partRequest->refresh();
        $part->refresh();

        $this->assertSame('pending', $partRequest->status);
        $this->assertSame(2, $part->quantity_on_hand);
    }

    public function test_inventory_deny_requires_note_and_cannot_deny_after_issue(): void
    {
        $inventoryManager = User::factory()->create(['role' => 'inventory_manager']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $mechanic->id,
            'assigned_mechanic_id' => $mechanic->id,
            'source' => 'walk_in',
            'status' => 'in_progress',
            'vehicle_plate' => 'INV-200',
            'vehicle_model' => 'Yaris',
            'issue_description' => 'Inventory deny test',
        ]);

        $serviceRequest->assignedMechanics()->attach([
            $mechanic->id => [
                'assigned_by' => $mechanic->id,
                'is_lead' => true,
                'assigned_at' => now(),
            ],
        ]);

        $part = Part::query()->create([
            'name' => 'Air Filter',
            'category' => 'Engine',
            'sku' => 'ENG-00003',
            'unit' => 'pcs',
            'quantity_on_hand' => 5,
            'reorder_level' => 1,
            'unit_cost' => 80,
            'is_active' => true,
        ]);

        $this->actingAs($mechanic)->post(route('service-requests.part-requests.store', $serviceRequest), [
            'part_id' => $part->id,
            'quantity_requested' => 1,
        ])->assertSessionHas('status', 'part-requested');

        $partRequest = PartRequest::query()->firstOrFail();

        $this->actingAs($inventoryManager)
            ->from(route('inventory.requests'))
            ->patch(route('inventory.part-requests.deny', $partRequest), [
                'decision_note' => '',
            ])
            ->assertSessionHasErrors('decision_note');

        $this->actingAs($inventoryManager)
            ->patch(route('inventory.part-requests.issue', $partRequest), [
                'quantity_issued' => 1,
            ])
            ->assertSessionHas('status', 'part-issued');

        $this->actingAs($inventoryManager)
            ->from(route('inventory.requests'))
            ->patch(route('inventory.part-requests.deny', $partRequest), [
                'decision_note' => 'Out of stock',
            ])
            ->assertSessionHasErrors('part_request');

        $partRequest->refresh();
        $this->assertSame('issued', $partRequest->status);
    }

    public function test_cannot_bill_parts_on_approval_without_inventory_receipt(): void
    {
        $inventoryManager = User::factory()->create(['role' => 'inventory_manager']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $mechanic->id,
            'assigned_mechanic_id' => $mechanic->id,
            'source' => 'walk_in',
            'status' => 'in_progress',
            'vehicle_plate' => 'INV-300',
            'vehicle_model' => 'Vitz',
            'issue_description' => 'Service',
            'assigned_at' => now(),
            'started_at' => now(),
        ]);

        $serviceRequest->assignedMechanics()->attach([
            $mechanic->id => [
                'assigned_by' => $mechanic->id,
                'is_lead' => true,
                'assigned_at' => now(),
            ],
        ]);

        $part = Part::query()->create([
            'name' => 'Spark Plug',
            'category' => 'Engine',
            'sku' => 'ENG-00099',
            'unit' => 'pcs',
            'quantity_on_hand' => 5,
            'reorder_level' => 1,
            'unit_cost' => 50,
            'is_active' => true,
        ]);

        $this->actingAs($mechanic)->post(route('service-requests.part-requests.store', $serviceRequest), [
            'part_id' => $part->id,
            'quantity_requested' => 1,
        ])->assertSessionHas('status', 'part-requested');

        $partRequest = PartRequest::query()->firstOrFail();

        $this->actingAs($inventoryManager)->patch(route('inventory.part-requests.issue', $partRequest), [
            'quantity_issued' => 1,
        ])->assertSessionHas('status', 'part-issued');

        $this->actingAs($mechanic)->patch(route('service-requests.update-status', $serviceRequest), [
            'status' => 'pending_approval',
            'part_usages' => [
                ['part_id' => $part->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('part_usages');
    }
}

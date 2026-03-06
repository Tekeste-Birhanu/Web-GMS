<?php

namespace Tests\Feature\Inventory;

use App\Models\Part;
use App\Models\PartRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\LowStockPartNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LowStockNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_managers_receive_in_app_low_stock_alert_when_threshold_is_crossed(): void
    {
        Notification::fake();

        [$issuer, $secondaryManager, $partRequest] = $this->seedPendingPartRequest(
            quantityOnHand: 5,
            reorderLevel: 3,
            quantityRequested: 3,
        );

        $this
            ->actingAs($issuer)
            ->patch(route('inventory.part-requests.issue', $partRequest), [
                'quantity_issued' => 3,
                'decision_note' => 'Issued for urgent repair',
            ])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($issuer, LowStockPartNotification::class);
        Notification::assertSentTo($secondaryManager, LowStockPartNotification::class);

        $partRequest->refresh();
        $this->assertSame(2, $partRequest->part->fresh()->quantity_on_hand);
    }

    public function test_low_stock_alert_is_not_resent_while_item_is_already_in_low_stock_state(): void
    {
        Notification::fake();

        [$issuer, $secondaryManager, $partRequest] = $this->seedPendingPartRequest(
            quantityOnHand: 3,
            reorderLevel: 3,
            quantityRequested: 1,
        );

        $this
            ->actingAs($issuer)
            ->patch(route('inventory.part-requests.issue', $partRequest), [
                'quantity_issued' => 1,
                'decision_note' => 'Issued while already low',
            ])
            ->assertSessionHasNoErrors();

        Notification::assertNotSentTo($issuer, LowStockPartNotification::class);
        Notification::assertNotSentTo($secondaryManager, LowStockPartNotification::class);

        $partRequest->refresh();
        $this->assertSame(2, $partRequest->part->fresh()->quantity_on_hand);
    }

    /**
     * @return array{0: User, 1: User, 2: PartRequest}
     */
    private function seedPendingPartRequest(
        int $quantityOnHand,
        int $reorderLevel,
        int $quantityRequested,
    ): array {
        $issuer = User::factory()->create(['role' => 'inventory_manager']);
        $secondaryManager = User::factory()->create(['role' => 'inventory_manager']);
        $mechanic = User::factory()->create(['role' => 'mechanic']);
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $issuer->id,
            'assigned_mechanic_id' => $mechanic->id,
            'source' => 'walk_in',
            'status' => 'in_progress',
            'vehicle_plate' => 'LOW-1001',
            'vehicle_model' => 'Corolla',
            'issue_description' => 'Part replacement',
        ]);

        $part = Part::query()->create([
            'name' => 'Oil Filter',
            'category' => 'Engine',
            'sku' => 'ENG-00999',
            'unit' => 'pcs',
            'quantity_on_hand' => $quantityOnHand,
            'reorder_level' => $reorderLevel,
            'unit_cost' => 150,
            'is_active' => true,
        ]);

        $partRequest = PartRequest::query()->create([
            'service_request_id' => $serviceRequest->id,
            'part_id' => $part->id,
            'requested_by' => $mechanic->id,
            'quantity_requested' => $quantityRequested,
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        return [$issuer, $secondaryManager, $partRequest];
    }
}

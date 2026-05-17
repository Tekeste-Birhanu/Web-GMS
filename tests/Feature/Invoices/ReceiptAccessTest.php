<?php

namespace Tests\Feature\Invoices;

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_mechanic_and_chief_mechanic_cannot_view_paid_receipt(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);
        $leadMechanic = User::factory()->create(['role' => 'mechanic']);
        $teamMechanic = User::factory()->create(['role' => 'mechanic']);
        $chiefMechanic = User::factory()->create(['role' => 'chief_mechanic']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'assigned_mechanic_id' => $leadMechanic->id,
            'source' => 'walk_in',
            'status' => 'approved',
            'vehicle_plate' => 'RCT-9001',
            'vehicle_model' => 'Hilux',
            'issue_description' => 'Suspension check',
        ]);

        $serviceRequest->assignedMechanics()->attach([
            $leadMechanic->id => [
                'assigned_by' => $receptionist->id,
                'is_lead' => true,
                'assigned_at' => now(),
            ],
            $teamMechanic->id => [
                'assigned_by' => $receptionist->id,
                'is_lead' => false,
                'assigned_at' => now(),
            ],
        ]);

        $invoice = Invoice::query()->create([
            'service_request_id' => $serviceRequest->id,
            'parts_subtotal' => 300,
            'labor_amount' => 700,
            'other_charges' => 0,
            'total_amount' => 1000,
            'status' => 'paid',
            'issued_by' => $receptionist->id,
            'issued_at' => now()->subHour(),
            'paid_by' => $receptionist->id,
            'paid_at' => now()->subMinutes(30),
            'payment_method' => 'cash',
            'payment_reference' => 'CASH-001',
            'receipt_number' => 'RCPT-20260306-0001',
            'receipt_issued_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($teamMechanic)
            ->get(route('receipts.show', $invoice))
            ->assertForbidden();

        $this->actingAs($chiefMechanic)
            ->get(route('receipts.show', $invoice))
            ->assertForbidden();
    }

    public function test_unassigned_mechanic_cannot_view_paid_receipt(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);
        $leadMechanic = User::factory()->create(['role' => 'mechanic']);
        $otherMechanic = User::factory()->create(['role' => 'mechanic']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'assigned_mechanic_id' => $leadMechanic->id,
            'source' => 'walk_in',
            'status' => 'approved',
            'vehicle_plate' => 'RCT-9002',
            'vehicle_model' => 'Prius',
            'issue_description' => 'Routine check',
        ]);

        $serviceRequest->assignedMechanics()->attach([
            $leadMechanic->id => [
                'assigned_by' => $receptionist->id,
                'is_lead' => true,
                'assigned_at' => now(),
            ],
        ]);

        $invoice = Invoice::query()->create([
            'service_request_id' => $serviceRequest->id,
            'parts_subtotal' => 0,
            'labor_amount' => 500,
            'other_charges' => 0,
            'total_amount' => 500,
            'status' => 'paid',
            'issued_by' => $receptionist->id,
            'issued_at' => now()->subHour(),
            'paid_by' => $receptionist->id,
            'paid_at' => now()->subMinutes(20),
            'payment_method' => 'cash',
            'receipt_number' => 'RCPT-20260306-0002',
            'receipt_issued_at' => now()->subMinutes(20),
        ]);

        $this
            ->actingAs($otherMechanic)
            ->get(route('receipts.show', $invoice))
            ->assertForbidden();
    }
}

<?php

namespace Tests\Feature\Invoices;

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_download_paid_receipt_file(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'source' => 'online',
            'status' => 'approved',
            'vehicle_plate' => 'RCT-7777',
            'vehicle_model' => 'Yaris',
            'issue_description' => 'Brake service',
        ]);

        $invoice = Invoice::query()->create([
            'service_request_id' => $serviceRequest->id,
            'parts_subtotal' => 100,
            'labor_amount' => 200,
            'other_charges' => 0,
            'total_amount' => 300,
            'status' => 'paid',
            'issued_by' => $receptionist->id,
            'issued_at' => now()->subHour(),
            'paid_by' => $receptionist->id,
            'paid_at' => now()->subMinutes(20),
            'payment_method' => 'cash',
            'receipt_number' => 'RCPT-20260420-0001',
            'receipt_issued_at' => now()->subMinutes(20),
        ]);

        $this->actingAs($customer)
            ->get(route('receipts.download', $invoice))
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=UTF-8');
    }
}

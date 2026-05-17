<?php

namespace Tests\Feature\Invoices;

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerPaymentProofTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_submit_transfer_proof_for_issued_invoice(): void
    {
        Storage::fake('local');
        [$invoice, $customer] = $this->createIssuedInvoice();

        $this->actingAs($customer)
            ->post(route('payments.offline.submit', $invoice), [
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'TXN-9001',
                'payment_proof' => UploadedFile::fake()->create('proof.jpg', 120, 'image/jpeg'),
            ])
            ->assertRedirect();

        $invoice->refresh();

        $this->assertSame('pending', $invoice->customer_payment_status);
        $this->assertSame('bank_transfer', $invoice->customer_payment_method);
        $this->assertSame('TXN-9001', $invoice->customer_payment_reference);
        $this->assertNotNull($invoice->customer_payment_submitted_at);
        $this->assertNotNull($invoice->customer_payment_proof_path);
        Storage::disk('local')->assertExists((string) $invoice->customer_payment_proof_path);
    }

    public function test_customer_can_submit_cbe_transfer_proof_for_issued_invoice(): void
    {
        Storage::fake('local');
        [$invoice, $customer] = $this->createIssuedInvoice();

        $this->actingAs($customer)
            ->post(route('payments.offline.submit', $invoice), [
                'payment_method' => 'cbe_bank_transfer',
                'payment_reference' => 'CBE-9001',
                'payment_proof' => UploadedFile::fake()->create('proof.jpg', 120, 'image/jpeg'),
            ])
            ->assertRedirect();

        $invoice->refresh();

        $this->assertSame('pending', $invoice->customer_payment_status);
        $this->assertSame('cbe_bank_transfer', $invoice->customer_payment_method);
        $this->assertSame('CBE-9001', $invoice->customer_payment_reference);
    }

    public function test_receptionist_can_approve_customer_submitted_payment_proof(): void
    {
        Storage::fake('local');
        [$invoice, $customer] = $this->createIssuedInvoice();
        $receptionist = User::factory()->create(['role' => 'receptionist']);

        $this->actingAs($customer)->post(route('payments.offline.submit', $invoice), [
            'payment_method' => 'mobile_money',
            'payment_reference' => 'MM-111',
            'payment_proof' => UploadedFile::fake()->create('proof.jpg', 120, 'image/jpeg'),
        ])->assertRedirect();

        $this->actingAs($receptionist)
            ->patch(route('payments.offline.approve', $invoice))
            ->assertRedirect();

        $invoice->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertSame('approved', $invoice->customer_payment_status);
        $this->assertSame('mobile_money', $invoice->payment_method);
        $this->assertSame('MM-111', $invoice->payment_reference);
        $this->assertNotNull($invoice->receipt_number);
        $this->assertNotNull($invoice->paid_at);
    }

    public function test_receptionist_can_mark_invoice_paid_with_telebirr(): void
    {
        [$invoice] = $this->createIssuedInvoice();
        $receptionist = User::factory()->create(['role' => 'receptionist']);

        $this->actingAs($receptionist)
            ->patch(route('service-requests.invoice.pay', $invoice->serviceRequest), [
                'payment_method' => 'telebirr',
                'payment_reference' => 'TBR-100',
            ])
            ->assertRedirect();

        $invoice->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertSame('telebirr', $invoice->payment_method);
        $this->assertSame('TBR-100', $invoice->payment_reference);
        $this->assertNotNull($invoice->receipt_number);
    }

    public function test_mechanic_and_chief_mechanic_cannot_view_customer_payment_proof(): void
    {
        Storage::fake('local');
        [$invoice, $customer] = $this->createIssuedInvoice();
        $mechanic = User::factory()->create(['role' => 'mechanic']);
        $chiefMechanic = User::factory()->create(['role' => 'chief_mechanic']);

        $this->actingAs($customer)->post(route('payments.offline.submit', $invoice), [
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'TXN-9002',
            'payment_proof' => UploadedFile::fake()->create('proof.jpg', 120, 'image/jpeg'),
        ])->assertRedirect();

        $invoice->refresh();

        $this->actingAs($mechanic)
            ->get(route('payments.offline.proof.show', $invoice))
            ->assertForbidden();

        $this->actingAs($chiefMechanic)
            ->get(route('payments.offline.proof.show', $invoice))
            ->assertForbidden();
    }

    public function test_receptionist_can_reject_customer_submitted_payment_proof(): void
    {
        Storage::fake('local');
        [$invoice, $customer] = $this->createIssuedInvoice();
        $receptionist = User::factory()->create(['role' => 'receptionist']);

        $this->actingAs($customer)->post(route('payments.offline.submit', $invoice), [
            'payment_method' => 'other',
            'payment_reference' => 'CASH-DEPOSIT-88',
            'payment_proof' => UploadedFile::fake()->create('proof.jpg', 120, 'image/jpeg'),
        ])->assertRedirect();

        $this->actingAs($receptionist)
            ->patch(route('payments.offline.reject', $invoice), [
                'rejection_reason' => 'Uploaded proof is blurred. Please upload a clear slip.',
            ])
            ->assertRedirect();

        $invoice->refresh();

        $this->assertSame('issued', $invoice->status);
        $this->assertSame('rejected', $invoice->customer_payment_status);
        $this->assertSame('Uploaded proof is blurred. Please upload a clear slip.', $invoice->customer_payment_rejection_reason);
        $this->assertNotNull($invoice->customer_payment_reviewed_at);
    }

    /**
     * @return array{0: Invoice, 1: User}
     */
    private function createIssuedInvoice(): array
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $customer = User::factory()->create(['role' => 'customer']);

        $serviceRequest = ServiceRequest::query()->create([
            'customer_id' => $customer->id,
            'created_by' => $receptionist->id,
            'source' => 'online',
            'status' => 'approved',
            'vehicle_plate' => 'RCT-OFF-01',
            'vehicle_model' => 'Yaris',
            'issue_description' => 'Oil leak fix',
        ]);

        $invoice = Invoice::query()->create([
            'service_request_id' => $serviceRequest->id,
            'parts_subtotal' => 100,
            'labor_amount' => 300,
            'other_charges' => 0,
            'total_amount' => 400,
            'status' => 'issued',
            'issued_by' => $receptionist->id,
            'issued_at' => now(),
        ]);

        return [$invoice, $customer];
    }
}

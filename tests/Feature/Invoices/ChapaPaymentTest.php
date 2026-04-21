<?php

namespace Tests\Feature\Invoices;

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChapaPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_initialize_redirects_customer_to_chapa_checkout_url(): void
    {
        config()->set('services.chapa.secret_key', 'CHASECK_TEST-123');
        config()->set('services.chapa.base_url', 'https://api.chapa.co/v1');

        [$invoice, $customer] = $this->createIssuedInvoice();

        Http::fake([
            'https://api.chapa.co/v1/transaction/initialize' => Http::response([
                'status' => 'success',
                'data' => [
                    'checkout_url' => 'https://checkout.chapa.co/checkout/payment/ABC123',
                ],
            ], 200),
        ]);

        $this->actingAs($customer)
            ->post(route('payments.chapa.initialize', $invoice))
            ->assertRedirect('https://checkout.chapa.co/checkout/payment/ABC123');

        $invoice->refresh();
        $this->assertNotNull($invoice->chapa_tx_ref);

        Http::assertSent(function ($request) use ($invoice): bool {
            $callbackUrl = (string) data_get($request->data(), 'callback_url');
            $returnUrl = (string) data_get($request->data(), 'return_url');

            return str_contains($callbackUrl, 'tx_ref='.$invoice->chapa_tx_ref)
                && str_contains($returnUrl, '/payments/chapa/callback/'.$invoice->id)
                && str_contains($returnUrl, 'tx_ref='.$invoice->chapa_tx_ref);
        });
    }

    public function test_callback_marks_invoice_paid_after_successful_verification(): void
    {
        config()->set('services.chapa.secret_key', 'CHASECK_TEST-123');
        config()->set('services.chapa.base_url', 'https://api.chapa.co/v1');

        [$invoice, $customer] = $this->createIssuedInvoice();
        $receptionist = User::factory()->create(['role' => 'receptionist', 'is_active' => true]);

        Http::fake([
            'https://api.chapa.co/v1/transaction/verify/TX-1001' => Http::response([
                'status' => 'success',
                'data' => [
                    'status' => 'success',
                    'amount' => (string) $invoice->total_amount,
                    'currency' => 'ETB',
                    'tx_ref' => 'TX-1001',
                    'reference' => 'CHAPA-REF-1001',
                    'payment_method' => 'telebirr',
                ],
            ], 200),
        ]);

        $this->actingAs($customer)
            ->get(route('payments.chapa.callback', $invoice).'?tx_ref=TX-1001')
            ->assertRedirect(route('service-requests.show', $invoice->service_request_id));

        $invoice->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertSame('TX-1001', $invoice->chapa_tx_ref);
        $this->assertSame('CHAPA-REF-1001', $invoice->payment_reference);
        $this->assertNotNull($invoice->receipt_number);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $receptionist->id,
            'notifiable_type' => User::class,
        ]);
    }

    public function test_callback_uses_saved_invoice_tx_ref_when_query_tx_ref_is_missing(): void
    {
        config()->set('services.chapa.secret_key', 'CHASECK_TEST-123');
        config()->set('services.chapa.base_url', 'https://api.chapa.co/v1');

        [$invoice, $customer] = $this->createIssuedInvoice();
        $invoice->update(['chapa_tx_ref' => 'TX-1002']);

        Http::fake([
            'https://api.chapa.co/v1/transaction/verify/TX-1002' => Http::response([
                'status' => 'success',
                'data' => [
                    'status' => 'success',
                    'amount' => (string) $invoice->total_amount,
                    'currency' => 'ETB',
                    'tx_ref' => 'TX-1002',
                    'reference' => 'CHAPA-REF-1002',
                    'payment_method' => 'telebirr',
                ],
            ], 200),
        ]);

        $this->actingAs($customer)
            ->get(route('payments.chapa.callback', $invoice))
            ->assertRedirect(route('service-requests.show', $invoice->service_request_id));

        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_webhook_marks_invoice_paid_when_signature_is_valid(): void
    {
        config()->set('services.chapa.secret_key', 'CHASECK_TEST-123');
        config()->set('services.chapa.base_url', 'https://api.chapa.co/v1');
        config()->set('services.chapa.webhook_secret', 'webhook-secret-123');

        [$invoice] = $this->createIssuedInvoice();
        $invoice->update(['chapa_tx_ref' => 'TX-2002']);

        Http::fake([
            'https://api.chapa.co/v1/transaction/verify/TX-2002' => Http::response([
                'status' => 'success',
                'data' => [
                    'status' => 'success',
                    'amount' => (string) $invoice->total_amount,
                    'currency' => 'ETB',
                    'tx_ref' => 'TX-2002',
                    'reference' => 'CHAPA-REF-2002',
                    'payment_method' => 'telebirr',
                ],
            ], 200),
        ]);

        $payload = [
            'event' => 'charge.success',
            'tx_ref' => 'TX-2002',
            'reference' => 'CHAPA-REF-2002',
            'amount' => (string) $invoice->total_amount,
            'currency' => 'ETB',
            'status' => 'success',
        ];

        $signature = hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), 'webhook-secret-123');

        $this->postJson(route('payments.chapa.webhook'), $payload, [
            'chapa-signature' => $signature,
        ])->assertOk();

        $invoice->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertSame('TX-2002', $invoice->chapa_tx_ref);
        $this->assertSame('CHAPA-REF-2002', $invoice->chapa_reference);
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        config()->set('services.chapa.webhook_secret', 'valid-secret');

        [$invoice] = $this->createIssuedInvoice();
        $invoice->update(['chapa_tx_ref' => 'TX-3003']);

        $payload = [
            'event' => 'charge.success',
            'tx_ref' => 'TX-3003',
        ];

        $this->postJson(route('payments.chapa.webhook'), $payload, [
            'chapa-signature' => 'invalid-signature',
        ])->assertStatus(401);

        $this->assertSame('issued', $invoice->fresh()->status);
    }

    public function test_webhook_marks_invoice_paid_for_nested_data_payload_shape(): void
    {
        config()->set('services.chapa.secret_key', 'CHASECK_TEST-123');
        config()->set('services.chapa.base_url', 'https://api.chapa.co/v1');
        config()->set('services.chapa.webhook_secret', 'webhook-secret-123');

        [$invoice] = $this->createIssuedInvoice();
        $invoice->update(['chapa_tx_ref' => 'TX-4004']);

        Http::fake([
            'https://api.chapa.co/v1/transaction/verify/TX-4004' => Http::response([
                'status' => 'success',
                'data' => [
                    'status' => 'success',
                    'amount' => (string) $invoice->total_amount,
                    'currency' => 'ETB',
                    'tx_ref' => 'TX-4004',
                    'reference' => 'CHAPA-REF-4004',
                    'payment_method' => 'telebirr',
                ],
            ], 200),
        ]);

        $payload = [
            'event' => 'charge.success',
            'data' => [
                'tx_ref' => 'TX-4004',
                'reference' => 'CHAPA-REF-4004',
                'meta' => [
                    'invoice_id' => (string) $invoice->id,
                ],
            ],
        ];

        $signature = hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), 'webhook-secret-123');

        $this->postJson(route('payments.chapa.webhook'), $payload, [
            'chapa-signature' => $signature,
        ])->assertOk();

        $this->assertSame('paid', $invoice->fresh()->status);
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
            'vehicle_plate' => 'RCT-CHK-01',
            'vehicle_model' => 'Corolla',
            'issue_description' => 'Brake service',
        ]);

        $invoice = Invoice::query()->create([
            'service_request_id' => $serviceRequest->id,
            'parts_subtotal' => 400,
            'labor_amount' => 600,
            'other_charges' => 0,
            'total_amount' => 1000,
            'status' => 'issued',
            'issued_by' => $receptionist->id,
            'issued_at' => now(),
        ]);

        return [$invoice, $customer];
    }
}

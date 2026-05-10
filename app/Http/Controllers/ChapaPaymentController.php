<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\NotificationHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChapaPaymentController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function callback(Request $request, Invoice $invoice): RedirectResponse
    {
        Log::info('Chapa callback received.', [
            'invoice_id' => $invoice->id,
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'query' => $request->query(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $txRef = $this->extractTxRef($request->all(), (string) $invoice->chapa_tx_ref);

        if ($txRef === '') {
            $this->logPaymentFailure($request, $invoice, 'callback_missing_tx_ref', [
                'invoice_id' => $invoice->id,
            ]);
            return $this->callbackRedirect($request)->withErrors([
                'invoice' => 'Missing transaction reference from Chapa callback.',
            ]);
        }

        $verification = $this->verifyTransaction($txRef);

        if (! $this->isSuccessfulVerification($verification)) {
            $this->logPaymentFailure($request, $invoice, 'callback_verification_failed', [
                'invoice_id' => $invoice->id,
                'tx_ref' => $txRef,
            ]);
            return $this->callbackRedirect($request)->withErrors([
                'invoice' => 'Payment could not be verified.',
            ]);
        }

        if (! $this->invoiceMatchesVerification($invoice, $verification)) {
            Log::warning('Chapa callback verification mismatch.', [
                'invoice_id' => $invoice->id,
                'tx_ref' => $txRef,
                'verified_amount' => $verification['amount'] ?? null,
                'verified_currency' => $verification['currency'] ?? null,
                'invoice_amount' => (float) $invoice->total_amount,
            ]);
            $this->logPaymentFailure($request, $invoice, 'callback_verification_mismatch', [
                'invoice_id' => $invoice->id,
                'tx_ref' => $txRef,
                'verified_amount' => $verification['amount'] ?? null,
                'verified_currency' => $verification['currency'] ?? null,
                'invoice_amount' => (float) $invoice->total_amount,
            ]);

            return $this->callbackRedirect($request)->withErrors([
                'invoice' => 'Payment details did not match this invoice.',
            ]);
        }

        $this->markInvoicePaid($invoice, $verification, $txRef, 'callback', $request);

        return $this->callbackRedirect($request)->with('status', 'invoice-paid');
    }

    public function initialize(Request $request, Invoice $invoice): RedirectResponse
    {
        $user = $request->user();
        $invoice->loadMissing('serviceRequest.customer');

        if (! $user || $user->role !== 'customer') {
            abort(403);
        }

        if (! $invoice->serviceRequest || (int) $invoice->serviceRequest->customer_id !== (int) $user->id) {
            abort(403);
        }

        if ($invoice->status !== 'issued') {
            return back()->withErrors([
                'invoice' => 'Only issued invoices can be paid via Chapa.',
            ]);
        }

        $secret = (string) config('services.chapa.secret_key');
        $baseUrl = rtrim((string) config('services.chapa.base_url'), '/');
        if ($secret === '' || $baseUrl === '') {
            $this->logPaymentFailure($request, $invoice, 'initialize_config_missing', [
                'invoice_id' => $invoice->id,
            ]);
            return back()->withErrors([
                'invoice' => 'Chapa is not configured. Set CHAPA_SECRET_KEY and CHAPA_BASE_URL.',
            ]);
        }

        $customer = $invoice->serviceRequest->customer;
        $email = trim((string) ($customer?->email ?? ''));
        if ($email === '') {
            $this->logPaymentFailure($request, $invoice, 'initialize_customer_email_missing', [
                'invoice_id' => $invoice->id,
                'customer_id' => $customer?->id,
            ]);
            return back()->withErrors([
                'invoice' => 'Customer email is required to start Chapa payment.',
            ]);
        }

        $name = trim((string) ($customer?->name ?? 'Customer'));
        [$firstName, $lastName] = array_pad(preg_split('/\s+/', $name, 2) ?: [], 2, '');
        $txRef = 'INV-'.$invoice->id.'-'.now()->format('YmdHis').'-'.strtolower((string) str()->random(6));

        $invoice->forceFill([
            'chapa_tx_ref' => $txRef,
        ])->save();

        $customTitle = substr('Invoice '.$invoice->id, 0, 16);

        $payload = [
            'amount' => number_format((float) $invoice->total_amount, 2, '.', ''),
            'currency' => 'ETB',
            'email' => $email,
            'first_name' => $firstName !== '' ? $firstName : 'Customer',
            'last_name' => $lastName,
            'phone_number' => $this->chapaPhoneNumber($customer?->phone),
            'tx_ref' => $txRef,
            'callback_url' => route('payments.chapa.callback', $invoice).'?tx_ref='.$txRef,
            // Route browser return through callback too, so user return can verify payment even if webhook is delayed/unreachable.
            'return_url' => route('payments.chapa.callback', $invoice).'?tx_ref='.$txRef,
            'customization' => [
                'title' => $customTitle,
                'description' => 'Service payment',
            ],
            'meta' => [
                'invoice_id' => (string) $invoice->id,
                'service_request_id' => (string) $invoice->service_request_id,
            ],
        ];

        if ($payload['phone_number'] === null) {
            unset($payload['phone_number']);
        }

        try {
            $response = $this->chapaHttpClient($secret)
                ->post($baseUrl.'/transaction/initialize', $payload);
        } catch (\Throwable $exception) {
            Log::error('Chapa initialize request failed.', [
                'invoice_id' => $invoice->id,
                'message' => $exception->getMessage(),
            ]);
            $this->logPaymentFailure($request, $invoice, 'initialize_request_failed', [
                'invoice_id' => $invoice->id,
                'error' => $exception->getMessage(),
            ]);

            return back()->withErrors([
                'invoice' => 'Could not start Chapa payment right now. Please try again.',
            ]);
        }

        if (! $response->ok()) {
            Log::warning('Chapa initialize returned non-OK status.', [
                'invoice_id' => $invoice->id,
                'status' => $response->status(),
                'body' => $response->json(),
                'raw_body' => $response->body(),
            ]);
            $this->logPaymentFailure($request, $invoice, 'initialize_non_ok_response', [
                'invoice_id' => $invoice->id,
                'status' => $response->status(),
            ]);

            return back()->withErrors([
                'invoice' => 'Chapa could not initialize payment. Please try again.',
            ]);
        }

        $body = $response->json();
        $status = strtolower((string) ($body['status'] ?? ''));
        $checkoutUrl = (string) ($body['data']['checkout_url'] ?? '');

        if ($status !== 'success' || $checkoutUrl === '') {
            Log::warning('Chapa initialize returned invalid success payload.', [
                'invoice_id' => $invoice->id,
                'body' => $body,
                'raw_body' => $response->body(),
            ]);
            $this->logPaymentFailure($request, $invoice, 'initialize_invalid_payload', [
                'invoice_id' => $invoice->id,
                'status' => $status,
            ]);

            return back()->withErrors([
                'invoice' => (string) ($body['message'] ?? 'Failed to initiate payment with Chapa.'),
            ]);
        }

        return redirect()->away($checkoutUrl);
    }

    public function webhook(Request $request): JsonResponse
    {
        Log::info('Chapa webhook received.', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'headers' => [
                'chapa-signature' => $request->header('chapa-signature'),
                'x-chapa-signature' => $request->header('x-chapa-signature'),
            ],
            'payload' => $request->json()->all(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if (! $this->isWebhookSignatureValid($request)) {
            $this->logPaymentFailure($request, null, 'webhook_invalid_signature', [
                'ip' => $request->ip(),
            ]);
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = $request->json()->all();
        $event = strtolower((string) ($payload['event'] ?? data_get($payload, 'data.event', '')));

        if (! str_starts_with($event, 'charge.')) {
            return response()->json(['message' => 'Ignored.']);
        }

        $txRef = $this->extractTxRef($payload);
        if ($txRef === '') {
            $this->logPaymentFailure($request, null, 'webhook_missing_tx_ref', []);
            return response()->json(['message' => 'Missing tx_ref.']);
        }

        $invoice = $this->findInvoiceForWebhook($payload, $txRef);
        if (! $invoice) {
            Log::info('Chapa webhook could not map tx_ref to invoice.', [
                'tx_ref' => $txRef,
                'reference' => $payload['reference'] ?? null,
            ]);
            $this->logPaymentFailure($request, null, 'webhook_invoice_not_found', [
                'tx_ref' => $txRef,
                'reference' => $payload['reference'] ?? null,
            ]);

            return response()->json(['message' => 'No invoice match.']);
        }

        $verification = $this->verifyTransaction($txRef);
        if (! $this->isSuccessfulVerification($verification)) {
            Log::warning('Chapa webhook verification failed.', [
                'invoice_id' => $invoice->id,
                'tx_ref' => $txRef,
            ]);
            $this->logPaymentFailure($request, $invoice, 'webhook_verification_failed', [
                'invoice_id' => $invoice->id,
                'tx_ref' => $txRef,
            ]);

            return response()->json(['message' => 'Verification failed.']);
        }

        if (! $this->invoiceMatchesVerification($invoice, $verification)) {
            Log::warning('Chapa webhook verification mismatch.', [
                'invoice_id' => $invoice->id,
                'tx_ref' => $txRef,
                'verified_amount' => $verification['amount'] ?? null,
                'verified_currency' => $verification['currency'] ?? null,
                'invoice_amount' => (float) $invoice->total_amount,
            ]);
            $this->logPaymentFailure($request, $invoice, 'webhook_verification_mismatch', [
                'invoice_id' => $invoice->id,
                'tx_ref' => $txRef,
                'verified_amount' => $verification['amount'] ?? null,
                'verified_currency' => $verification['currency'] ?? null,
                'invoice_amount' => (float) $invoice->total_amount,
            ]);

            return response()->json(['message' => 'Verification mismatch.']);
        }

        $this->markInvoicePaid($invoice, $verification, $txRef, 'webhook', $request);

        return response()->json(['message' => 'ok']);
    }

    private function callbackRedirect(Request $request): RedirectResponse
    {
        if ($request->user()) {
            $serviceRequestId = (int) $request->route('invoice')->service_request_id;

            return redirect()->route('service-requests.show', $serviceRequestId);
        }

        return redirect()->route('homepage');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function verifyTransaction(string $txRef): ?array
    {
        $secret = (string) config('services.chapa.secret_key');
        $baseUrl = rtrim((string) config('services.chapa.base_url'), '/');

        if ($secret === '' || $baseUrl === '') {
            Log::error('Chapa config missing. Set CHAPA_SECRET_KEY and CHAPA_BASE_URL.');

            return null;
        }

        try {
            $response = $this->chapaHttpClient($secret)
                ->get($baseUrl.'/transaction/verify/'.$txRef);

            if (! $response->ok()) {
                Log::warning('Chapa verify endpoint returned non-OK status.', [
                    'tx_ref' => $txRef,
                    'status' => $response->status(),
                    'body' => $response->json(),
                    'raw_body' => $response->body(),
                ]);

                return null;
            }

            $body = $response->json();
            $data = $body['data'] ?? [];

            if (! is_array($data)) {
                return null;
            }

            return [
                'response_status' => strtolower((string) ($body['status'] ?? '')),
                'payment_status' => strtolower((string) ($data['status'] ?? '')),
                'amount' => $data['amount'] ?? null,
                'currency' => $data['currency'] ?? null,
                'tx_ref' => $data['tx_ref'] ?? null,
                'reference' => $data['reference'] ?? null,
                'payment_method' => $data['payment_method'] ?? null,
            ];
        } catch (\Throwable $exception) {
            Log::error('Chapa verify request failed.', [
                'tx_ref' => $txRef,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>|null  $verification
     */
    private function isSuccessfulVerification(?array $verification): bool
    {
        if (! is_array($verification)) {
            return false;
        }

        if (($verification['response_status'] ?? '') !== 'success') {
            return false;
        }

        return in_array($verification['payment_status'] ?? '', ['success', 'successful'], true);
    }

    private function invoiceMatchesVerification(Invoice $invoice, array $verification): bool
    {
        $verifiedAmount = round((float) ($verification['amount'] ?? -1), 2);
        $invoiceAmount = round((float) $invoice->total_amount, 2);
        $verifiedCurrency = strtoupper(trim((string) ($verification['currency'] ?? '')));

        return abs($invoiceAmount - $verifiedAmount) < 0.01
            && $verifiedCurrency === 'ETB';
    }

    private function isWebhookSignatureValid(Request $request): bool
    {
        $secret = (string) config('services.chapa.webhook_secret');
        $signature = (string) ($request->header('chapa-signature') ?? $request->header('x-chapa-signature') ?? '');

        if ($secret === '' || $signature === '') {
            return false;
        }

        $computed = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($computed, $signature);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function findInvoiceForWebhook(array $payload, string $txRef): ?Invoice
    {
        $metaInvoiceId = data_get($payload, 'meta.invoice_id') ?? data_get($payload, 'data.meta.invoice_id');
        if (is_numeric($metaInvoiceId)) {
            return Invoice::query()->find((int) $metaInvoiceId);
        }

        $reference = $payload['reference'] ?? data_get($payload, 'data.reference');

        return Invoice::query()
            ->where('chapa_tx_ref', $txRef)
            ->when(is_string($reference) && $reference !== '', function ($query) use ($reference) {
                $query->orWhere('chapa_reference', $reference)
                    ->orWhere('payment_reference', $reference);
            })
            ->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractTxRef(array $payload, string $fallback = ''): string
    {
        $txRef = trim((string) (
            $payload['tx_ref']
            ?? $payload['trx_ref']
            ?? data_get($payload, 'data.tx_ref')
            ?? data_get($payload, 'data.trx_ref')
            ?? $fallback
        ));

        return $txRef;
    }

    private function chapaHttpClient(string $secret): PendingRequest
    {
        return Http::withToken($secret)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(20)
            ->timeout(60)
            ->retry(3, 1500, throw: false)
            ->withOptions([
                'curl' => [
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                ],
            ]);
    }

    private function chapaPhoneNumber(?string $phone): ?string
    {
        $normalized = preg_replace('/\D+/', '', (string) $phone);

        if ($normalized === '') {
            return null;
        }

        if (str_starts_with($normalized, '251') && strlen($normalized) === 12) {
            return '0'.substr($normalized, 3);
        }

        if (strlen($normalized) === 9 && str_starts_with($normalized, '9')) {
            return '0'.$normalized;
        }

        if (strlen($normalized) === 10 && preg_match('/^0[79]\d{8}$/', $normalized) === 1) {
            return $normalized;
        }

        return null;
    }

    private function markInvoicePaid(
        Invoice $invoice,
        array $verification,
        string $txRef,
        string $source,
        Request $request,
    ): void {
        DB::transaction(function () use ($invoice, $verification, $txRef, $source, $request): void {
            /** @var Invoice|null $fresh */
            $fresh = Invoice::query()->lockForUpdate()->find($invoice->id);
            if (! $fresh) {
                return;
            }

            $verifiedReference = (string) ($verification['reference'] ?? $txRef);
            $paymentMethod = trim((string) ($verification['payment_method'] ?? '')) !== ''
                ? 'mobile_money'
                : ($fresh->payment_method ?: 'mobile_money');

            if ($fresh->status === 'paid') {
                $fresh->forceFill([
                    'chapa_tx_ref' => $fresh->chapa_tx_ref ?: $txRef,
                    'chapa_reference' => $fresh->chapa_reference ?: $verifiedReference,
                    'chapa_paid_verified_at' => $fresh->chapa_paid_verified_at ?: now(),
                ])->save();

                return;
            }

            $fresh->update([
                'status' => 'paid',
                'paid_at' => now(),
                'payment_method' => $paymentMethod,
                'payment_reference' => $verifiedReference,
                'chapa_tx_ref' => $txRef,
                'chapa_reference' => $verifiedReference,
                'chapa_paid_verified_at' => now(),
                'receipt_number' => $fresh->receipt_number ?? $this->generateReceiptNumber(),
                'receipt_issued_at' => $fresh->receipt_issued_at ?? now(),
            ]);

            $serviceRequest = $fresh->serviceRequest()->with('customer')->first();
            if ($serviceRequest && $serviceRequest->customer) {
                NotificationHelper::sendServiceUpdate(
                    [$serviceRequest->customer],
                    (int) $serviceRequest->id,
                    'invoice.paid',
                    'Payment Received',
                    'Payment for request #'.$serviceRequest->id.' was confirmed through Chapa.'
                );

                $receptionists = User::query()
                    ->where('role', 'receptionist')
                    ->where('is_active', true)
                    ->get();

                NotificationHelper::sendServiceUpdate(
                    $receptionists,
                    (int) $serviceRequest->id,
                    'invoice.paid.gateway.reception',
                    'Gateway Payment Confirmed',
                    'Customer payment for request #'.$serviceRequest->id.' was verified via Chapa. '
                    .'Amount: ETB '.number_format((float) $fresh->total_amount, 2)
                    .'. Reference: '.$verifiedReference.'.'
                );
            }

            $this->auditLogger->log($request, 'invoice.paid.gateway', $fresh, [
                'source' => $source,
                'service_request_id' => $fresh->service_request_id,
                'payment_method' => $fresh->payment_method,
                'payment_reference' => $fresh->payment_reference,
                'chapa_tx_ref' => $fresh->chapa_tx_ref,
                'chapa_reference' => $fresh->chapa_reference,
                'total_amount' => $fresh->total_amount,
            ]);
        });
    }

    private function generateReceiptNumber(): string
    {
        $datePart = now()->format('Ymd');
        $prefix = 'RCPT-'.$datePart.'-';

        $lastReceipt = Invoice::query()
            ->where('receipt_number', 'like', $prefix.'%')
            ->orderByDesc('receipt_number')
            ->value('receipt_number');

        $next = 1;
        if (is_string($lastReceipt) && preg_match('/-(\d{4})$/', $lastReceipt, $matches) === 1) {
            $next = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function logPaymentFailure(Request $request, ?Invoice $invoice, string $reason, array $metadata = []): void
    {
        $this->auditLogger->log($request, 'invoice.payment.failed', $invoice, [
            'reason' => $reason,
            ...$metadata,
        ]);
    }
}

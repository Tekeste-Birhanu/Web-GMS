<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\GaragePaymentSettings;
use App\Support\NotificationHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function issue(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'receptionist') {
            abort(403);
        }

        if ($serviceRequest->status !== 'approved') {
            return back()->withErrors([
                'invoice' => 'Invoice can only be issued after the request is approved.',
            ]);
        }

        $validated = $request->validate([
            'labor_amount' => ['required', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $existingInvoice = $serviceRequest->invoice;
        if ($existingInvoice && $existingInvoice->status === 'paid') {
            return back()->withErrors([
                'invoice' => 'Paid invoice cannot be modified.',
            ]);
        }

        $partsSubtotal = (float) $serviceRequest->parts()->get()->sum(function ($part) {
            $unitCost = (float) ($part->pivot->unit_cost_snapshot ?? $part->unit_cost ?? 0);

            return $unitCost * (int) $part->pivot->quantity_used;
        });

        $laborAmount = (float) $validated['labor_amount'];
        $otherCharges = (float) ($validated['other_charges'] ?? 0);
        $totalAmount = $partsSubtotal + $laborAmount + $otherCharges;

        $invoice = Invoice::updateOrCreate(
            ['service_request_id' => $serviceRequest->id],
            [
                'parts_subtotal' => $partsSubtotal,
                'labor_amount' => $laborAmount,
                'other_charges' => $otherCharges,
                'total_amount' => $totalAmount,
                'status' => 'issued',
                'issued_by' => $user->id,
                'issued_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        NotificationHelper::sendServiceUpdate(
            [$serviceRequest->customer],
            $serviceRequest->id,
            'invoice.issued',
            'Invoice Issued',
            'Invoice for request #'.$serviceRequest->id.' is ready. Total: ETB '.number_format($invoice->total_amount, 2)
        );

        $this->auditLogger->log($request, 'invoice.issued', $invoice, [
            'service_request_id' => $serviceRequest->id,
            'parts_subtotal' => $invoice->parts_subtotal,
            'labor_amount' => $invoice->labor_amount,
            'other_charges' => $invoice->other_charges,
            'total_amount' => $invoice->total_amount,
        ]);

        return back()->with('status', 'invoice-issued');
    }

    public function markPaid(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'receptionist') {
            abort(403);
        }

        $invoice = $serviceRequest->invoice;

        if (! $invoice || $invoice->status !== 'issued') {
            return back()->withErrors([
                'invoice' => 'Only issued invoices can be marked as paid.',
            ]);
        }

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in($this->manualPaymentMethodKeys())],
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $invoice->update([
            'status' => 'paid',
            'paid_by' => $user->id,
            'paid_at' => now(),
            'payment_method' => $validated['payment_method'],
            'payment_reference' => $validated['payment_reference'] ?? null,
            'receipt_number' => $invoice->receipt_number ?? $this->generateReceiptNumber(),
            'receipt_issued_at' => now(),
        ]);

        NotificationHelper::sendServiceUpdate(
            [$serviceRequest->customer],
            $serviceRequest->id,
            'invoice.paid',
            'Payment Received',
            'Payment for request #'.$serviceRequest->id.' has been received manually by receptionist.'
        );

        $this->auditLogger->log($request, 'invoice.paid', $invoice, [
            'service_request_id' => $serviceRequest->id,
            'payment_method' => $invoice->payment_method,
            'payment_reference' => $invoice->payment_reference,
            'receipt_number' => $invoice->receipt_number,
            'total_amount' => $invoice->total_amount,
        ]);

        return back()->with('status', 'invoice-paid');
    }

    public function submitCustomerPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $user = $request->user();
        $invoice->loadMissing('serviceRequest.customer');

        if ($user->role !== 'customer') {
            abort(403);
        }

        if (! $invoice->serviceRequest || (int) $invoice->serviceRequest->customer_id !== (int) $user->id) {
            abort(403);
        }

        if ($invoice->status !== 'issued') {
            return back()->withErrors([
                'invoice' => __('Payment proof can only be submitted for issued invoices.'),
            ]);
        }

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in($this->customerPaymentMethodKeys())],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $proofFile = $request->file('payment_proof');
        if (! $proofFile) {
            return back()->withErrors([
                'invoice' => __('Payment proof file is required.'),
            ]);
        }

        $path = $proofFile->store('payment-proofs', 'local');

        if ($invoice->customer_payment_proof_path && Storage::disk('local')->exists($invoice->customer_payment_proof_path)) {
            Storage::disk('local')->delete($invoice->customer_payment_proof_path);
        }

        $invoice->update([
            'customer_payment_method' => $validated['payment_method'],
            'customer_payment_reference' => $validated['payment_reference'] ?? null,
            'customer_payment_proof_path' => $path,
            'customer_payment_submitted_at' => now(),
            'customer_payment_status' => 'pending',
            'customer_payment_reviewed_by' => null,
            'customer_payment_reviewed_at' => null,
            'customer_payment_rejection_reason' => null,
        ]);

        $receptionists = User::query()
            ->where('role', 'receptionist')
            ->where('is_active', true)
            ->get();

        NotificationHelper::sendServiceUpdate(
            $receptionists,
            (int) $invoice->service_request_id,
            'invoice.customer_payment.pending',
            'Payment Proof Pending Review',
            'Customer submitted payment proof for request #'.$invoice->service_request_id.'. Please review and approve/reject.'
        );

        $this->auditLogger->log($request, 'invoice.customer_payment.submitted', $invoice, [
            'service_request_id' => $invoice->service_request_id,
            'payment_method' => $invoice->customer_payment_method,
            'payment_reference' => $invoice->customer_payment_reference,
            'customer_payment_status' => $invoice->customer_payment_status,
        ]);

        return back()->with('status', 'payment-proof-submitted');
    }

    public function showCustomerPaymentProof(Request $request, Invoice $invoice): BinaryFileResponse
    {
        $serviceRequest = $invoice->serviceRequest;
        $user = $request->user();

        $canView = in_array($user->role, ['admin', 'receptionist', 'chief_mechanic'], true)
            || ($user->role === 'customer' && $serviceRequest && (int) $serviceRequest->customer_id === (int) $user->id);

        if (! $canView) {
            abort(403);
        }

        $path = (string) $invoice->customer_payment_proof_path;
        if ($path === '' || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($path));
    }

    public function approveCustomerPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'receptionist') {
            abort(403);
        }

        if ($invoice->status !== 'issued' || $invoice->customer_payment_status !== 'pending') {
            return back()->withErrors([
                'invoice' => __('Only pending customer payment submissions can be approved.'),
            ]);
        }

        $invoice->loadMissing('serviceRequest.customer');

        $invoice->update([
            'status' => 'paid',
            'paid_by' => $user->id,
            'paid_at' => now(),
            'payment_method' => $invoice->customer_payment_method ?: 'other',
            'payment_reference' => $invoice->customer_payment_reference,
            'receipt_number' => $invoice->receipt_number ?? $this->generateReceiptNumber(),
            'receipt_issued_at' => now(),
            'customer_payment_status' => 'approved',
            'customer_payment_reviewed_by' => $user->id,
            'customer_payment_reviewed_at' => now(),
            'customer_payment_rejection_reason' => null,
        ]);

        if ($invoice->serviceRequest && $invoice->serviceRequest->customer) {
            NotificationHelper::sendServiceUpdate(
                [$invoice->serviceRequest->customer],
                $invoice->service_request_id,
                'invoice.customer_payment.approved',
                'Payment Approved',
                'Your submitted payment proof for request #'.$invoice->service_request_id.' has been approved.'
            );
        }

        $this->auditLogger->log($request, 'invoice.customer_payment.approved', $invoice, [
            'service_request_id' => $invoice->service_request_id,
            'payment_method' => $invoice->payment_method,
            'payment_reference' => $invoice->payment_reference,
            'receipt_number' => $invoice->receipt_number,
        ]);

        return back()->with('status', 'invoice-paid');
    }

    public function rejectCustomerPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'receptionist') {
            abort(403);
        }

        if ($invoice->status !== 'issued' || $invoice->customer_payment_status !== 'pending') {
            return back()->withErrors([
                'invoice' => __('Only pending customer payment submissions can be rejected.'),
            ]);
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $invoice->loadMissing('serviceRequest.customer');

        $invoice->update([
            'customer_payment_status' => 'rejected',
            'customer_payment_reviewed_by' => $user->id,
            'customer_payment_reviewed_at' => now(),
            'customer_payment_rejection_reason' => $validated['rejection_reason'],
        ]);

        if ($invoice->serviceRequest && $invoice->serviceRequest->customer) {
            NotificationHelper::sendServiceUpdate(
                [$invoice->serviceRequest->customer],
                $invoice->service_request_id,
                'invoice.customer_payment.rejected',
                'Payment Proof Rejected',
                'Your submitted payment proof for request #'.$invoice->service_request_id.' was rejected. Reason: '.$validated['rejection_reason']
            );
        }

        $this->auditLogger->log($request, 'invoice.customer_payment.rejected', $invoice, [
            'service_request_id' => $invoice->service_request_id,
            'reason' => $validated['rejection_reason'],
        ]);

        return back()->with('status', 'payment-proof-rejected');
    }

    public function showReceipt(Request $request, Invoice $invoice): View
    {
        ['invoice' => $invoice, 'serviceRequest' => $serviceRequest] = $this->getAuthorizedReceiptContext($request, $invoice);

        return view('receipts.show', [
            'invoice' => $invoice,
            'serviceRequest' => $serviceRequest,
        ]);
    }

    public function downloadReceipt(Request $request, Invoice $invoice): StreamedResponse
    {
        ['invoice' => $invoice, 'serviceRequest' => $serviceRequest] = $this->getAuthorizedReceiptContext($request, $invoice);

        $fileName = ($invoice->receipt_number ?: 'receipt-'.$invoice->id).'.html';
        $html = view('receipts.show', [
            'invoice' => $invoice,
            'serviceRequest' => $serviceRequest,
        ])->render();

        return response()->streamDownload(function () use ($html): void {
            echo $html;
        }, $fileName, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    /**
     * @return array{invoice: Invoice, serviceRequest: ServiceRequest}
     */
    private function getAuthorizedReceiptContext(Request $request, Invoice $invoice): array
    {
        $invoice->load([
            'serviceRequest.customer',
            'serviceRequest.vehicle',
            'serviceRequest.parts',
            'serviceRequest.assignedMechanics:id',
            'issuer',
            'paymentReceiver',
        ]);

        $serviceRequest = $invoice->serviceRequest;
        $user = $request->user();

        $canView = in_array($user->role, ['admin', 'receptionist', 'chief_mechanic'], true)
            || ($user->role === 'customer' && (int) $serviceRequest->customer_id === (int) $user->id)
            || ($user->role === 'mechanic' && $serviceRequest->assignedMechanics->contains(fn ($mechanic) => (int) $mechanic->id === (int) $user->id));

        if (! $canView) {
            abort(403);
        }

        if ($invoice->status !== 'paid') {
            abort(404);
        }

        return [
            'invoice' => $invoice,
            'serviceRequest' => $serviceRequest,
        ];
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
     * @return array<int, string>
     */
    private function customerPaymentMethodKeys(): array
    {
        $methods = GaragePaymentSettings::getCustomerMethods();

        return array_values(array_unique([
            'bank_transfer',
            'mobile_money',
            ...array_keys(is_array($methods) ? $methods : []),
        ]));
    }

    /**
     * @return array<int, string>
     */
    private function manualPaymentMethodKeys(): array
    {
        return array_values(array_unique([
            'cash',
            ...$this->customerPaymentMethodKeys(),
        ]));
    }
}





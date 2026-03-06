<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Notifications\ServiceRequestUpdatedNotification;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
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

        Notification::send($serviceRequest->customer, new ServiceRequestUpdatedNotification(
            $serviceRequest->id,
            'Invoice Issued',
            'Invoice for request #'.$serviceRequest->id.' is ready. Total: ETB '.number_format($invoice->total_amount, 2)
        ));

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
            'payment_method' => ['required', Rule::in(['cash', 'bank_transfer', 'mobile_money', 'other'])],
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

        Notification::send($serviceRequest->customer, new ServiceRequestUpdatedNotification(
            $serviceRequest->id,
            'Payment Received',
            'Payment for request #'.$serviceRequest->id.' has been received manually by receptionist.'
        ));

        $this->auditLogger->log($request, 'invoice.paid', $invoice, [
            'service_request_id' => $serviceRequest->id,
            'payment_method' => $invoice->payment_method,
            'payment_reference' => $invoice->payment_reference,
            'receipt_number' => $invoice->receipt_number,
            'total_amount' => $invoice->total_amount,
        ]);

        return back()->with('status', 'invoice-paid');
    }

    public function showReceipt(Request $request, Invoice $invoice): View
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

        return view('receipts.show', [
            'invoice' => $invoice,
            'serviceRequest' => $serviceRequest,
        ]);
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
}







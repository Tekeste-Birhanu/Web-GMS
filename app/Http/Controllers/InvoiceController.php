<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Notifications\ServiceRequestUpdatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function issue(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();

        if (! in_array($user->role, ['admin', 'receptionist', 'chief_mechanic'], true)) {
            abort(403);
        }

        if (! in_array($serviceRequest->status, ['completed', 'closed'], true)) {
            return back()->withErrors([
                'invoice' => 'Invoice can only be issued after the request is completed.',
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

        return back()->with('status', 'invoice-issued');
    }

    public function markPaid(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();

        if (! in_array($user->role, ['admin', 'receptionist'], true)) {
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
        ]);

        Notification::send($serviceRequest->customer, new ServiceRequestUpdatedNotification(
            $serviceRequest->id,
            'Payment Received',
            'Payment for request #'.$serviceRequest->id.' has been received manually by receptionist.'
        ));

        return back()->with('status', 'invoice-paid');
    }
}

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Receipt {{ $invoice->receipt_number }}</h2>
            <div class="flex items-center gap-2 print:hidden">
                <a href="{{ route('service-requests.show', $serviceRequest) }}" class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">Back to request</a>
                <button onclick="window.print()" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Print Receipt</button>
            </div>
        </div>
    </x-slot>

    <style>
        @media print {
            .receipt-shell {
                max-width: 100% !important;
                padding: 0 !important;
            }

            .receipt-card {
                box-shadow: none !important;
                border-radius: 0 !important;
            }

            .receipt-card * {
                color: #111827 !important;
            }
        }
    </style>

    <div class="py-8 print:py-0">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 receipt-shell">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg print:shadow-none print:rounded-none receipt-card">
                <div class="p-8 space-y-6">
                    <div class="flex items-start justify-between border-b border-gray-200 pb-4">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-900">Web-GMS Garage</h3>
                            <p class="text-sm text-gray-600 mt-1">Manual Payment Receipt</p>
                        </div>
                        <div class="text-right text-sm text-gray-700 space-y-1">
                            <p><span class="font-semibold">Receipt No:</span> {{ $invoice->receipt_number }}</p>
                            <p><span class="font-semibold">Issued:</span> {{ optional($invoice->receipt_issued_at ?? $invoice->paid_at)->format('Y-m-d H:i') }}</p>
                            <p><span class="font-semibold">Payment Method:</span> {{ str_replace('_', ' ', ucfirst($invoice->payment_method ?? '')) }}</p>
                            @if ($invoice->payment_reference)
                                <p><span class="font-semibold">Reference:</span> {{ $invoice->payment_reference }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div class="rounded-md border border-gray-200 p-4">
                            <p class="text-xs uppercase text-gray-500">Customer</p>
                            <p class="mt-1 font-semibold text-gray-900">{{ $serviceRequest->customer?->name }}</p>
                            <p class="text-gray-700">{{ $serviceRequest->customer?->phone }}</p>
                            <p class="text-gray-700">{{ $serviceRequest->customer?->email }}</p>
                        </div>
                        <div class="rounded-md border border-gray-200 p-4">
                            <p class="text-xs uppercase text-gray-500">Service Request</p>
                            <p class="mt-1 text-gray-900">Request #{{ $serviceRequest->id }}</p>
                            <p class="text-gray-700">Vehicle: {{ $serviceRequest->vehicle_plate }} ({{ $serviceRequest->vehicle_model }})</p>
                            <p class="text-gray-700">Mechanic: {{ $serviceRequest->mechanic?->name ?? '-' }}</p>
                        </div>
                    </div>

                    <div class="rounded-md border border-gray-200 overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr>
                                    <td class="px-4 py-3 text-gray-600">Parts subtotal</td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900">ETB {{ number_format((float) $invoice->parts_subtotal, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 text-gray-600">Labor amount</td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900">ETB {{ number_format((float) $invoice->labor_amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 text-gray-600">Other charges</td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900">ETB {{ number_format((float) $invoice->other_charges, 2) }}</td>
                                </tr>
                                <tr class="bg-gray-50">
                                    <td class="px-4 py-3 text-gray-800 font-semibold">Total paid</td>
                                    <td class="px-4 py-3 text-right text-lg font-bold text-gray-900">ETB {{ number_format((float) $invoice->total_amount, 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div class="rounded-md border border-gray-200 p-4">
                            <p class="text-xs uppercase text-gray-500">Received By</p>
                            <p class="mt-1 font-semibold text-gray-900">{{ $invoice->paymentReceiver?->name ?? '-' }}</p>
                        </div>
                        <div class="rounded-md border border-gray-200 p-4">
                            <p class="text-xs uppercase text-gray-500">Notes</p>
                            <p class="mt-1 text-gray-700 whitespace-pre-wrap">{{ $invoice->notes ?: 'N/A' }}</p>
                        </div>
                    </div>

                    <p class="text-xs text-gray-500 text-center pt-2">This is a system-generated receipt for manual payment confirmation.</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

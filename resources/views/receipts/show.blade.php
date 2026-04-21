<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-lg sm:text-xl text-gray-800 leading-tight break-all">{{ __('Receipt') }} {{ $invoice->receipt_number }}</h2>
            <div class="grid w-full grid-cols-1 gap-2 sm:flex sm:w-auto sm:items-center print:hidden">
                <a href="{{ route('service-requests.show', $serviceRequest) }}" class="w-full rounded-md border border-gray-300 px-3 py-2 text-center text-sm text-gray-700 hover:bg-gray-50 sm:w-auto">{{ __('Back to request') }}</a>
                <button onclick="window.print()" class="inline-flex w-full items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 sm:w-auto">{{ __('Print Receipt') }}</button>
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
                <div class="p-4 sm:p-8 space-y-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-gray-200 pb-4">
                        <div>
                            <h3 class="text-xl sm:text-2xl font-bold text-gray-900">Rohobot Garage</h3>
                            <p class="text-sm text-gray-600 mt-1">{{ $invoice->chapa_paid_verified_at ? __('Gateway Payment Receipt') : __('Manual Payment Receipt') }}</p>
                        </div>
                        <div class="text-left sm:text-right text-sm text-gray-700 space-y-1">
                            <p><span class="font-semibold">{{ __('Receipt No:') }}</span> <span class="break-all">{{ $invoice->receipt_number }}</span></p>
                            <p><span class="font-semibold">{{ __('Issued:') }}</span> {{ optional($invoice->receipt_issued_at ?? $invoice->paid_at)->format('Y-m-d H:i') }}</p>
                            <p><span class="font-semibold">{{ __('Payment Method:') }}</span> {{ str_replace('_', ' ', ucfirst($invoice->payment_method ?? '')) }}</p>
                            @if ($invoice->payment_reference)
                                <p><span class="font-semibold">{{ __('Reference:') }}</span> <span class="break-all">{{ $invoice->payment_reference }}</span></p>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div class="rounded-md border border-gray-200 p-4">
                            <p class="text-xs uppercase text-gray-500">{{ __('Customer') }}</p>
                            <p class="mt-1 font-semibold text-gray-900">{{ $serviceRequest->customer?->name }}</p>
                            <p class="text-gray-700">{{ $serviceRequest->customer?->phone }}</p>
                            <p class="text-gray-700">{{ $serviceRequest->customer?->email }}</p>
                        </div>
                        <div class="rounded-md border border-gray-200 p-4">
                            <p class="text-xs uppercase text-gray-500">{{ __('Service Request') }}</p>
                            <p class="mt-1 text-gray-900">{{ __('Request') }} #{{ $serviceRequest->id }}</p>
                            <p class="text-gray-700">{{ __('Vehicle:') }} {{ $serviceRequest->vehicle_plate }} ({{ $serviceRequest->vehicle_model }})</p>
                            <p class="text-gray-700">{{ __('Mechanic:') }} {{ $serviceRequest->mechanic?->name ?? '-' }}</p>
                        </div>
                    </div>

                    <div class="rounded-md border border-gray-200 overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200 text-xs sm:text-sm">
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr>
                                    <td class="px-3 sm:px-4 py-3 text-gray-600">{{ __('Parts subtotal') }}</td>
                                    <td class="px-3 sm:px-4 py-3 text-right font-semibold text-gray-900">ETB {{ number_format((float) $invoice->parts_subtotal, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-3 sm:px-4 py-3 text-gray-600">{{ __('Labor amount') }}</td>
                                    <td class="px-3 sm:px-4 py-3 text-right font-semibold text-gray-900">ETB {{ number_format((float) $invoice->labor_amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-3 sm:px-4 py-3 text-gray-600">{{ __('Other charges') }}</td>
                                    <td class="px-3 sm:px-4 py-3 text-right font-semibold text-gray-900">ETB {{ number_format((float) $invoice->other_charges, 2) }}</td>
                                </tr>
                                <tr class="bg-gray-50">
                                    <td class="px-3 sm:px-4 py-3 text-gray-800 font-semibold">{{ __('Total paid') }}</td>
                                    <td class="px-3 sm:px-4 py-3 text-right text-base sm:text-lg font-bold text-gray-900">ETB {{ number_format((float) $invoice->total_amount, 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div class="rounded-md border border-gray-200 p-4">
                            <p class="text-xs uppercase text-gray-500">{{ __('Received By') }}</p>
                            <p class="mt-1 font-semibold text-gray-900">{{ $invoice->paymentReceiver?->name ?? '-' }}</p>
                        </div>
                        <div class="rounded-md border border-gray-200 p-4">
                            <p class="text-xs uppercase text-gray-500">{{ __('Notes') }}</p>
                            <p class="mt-1 text-gray-700 whitespace-pre-wrap">{{ $invoice->notes ?: __('N/A') }}</p>
                        </div>
                    </div>

                    <p class="text-xs text-gray-500 text-center pt-2">{{ __('This is a system-generated receipt for manual payment confirmation.') }}</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

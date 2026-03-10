<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Reports') }}</h2>
            <div class="flex items-center gap-2 print:hidden">
                <a href="{{ route('reports.export', ['period' => $period, 'date' => $anchorDate]) }}" class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">{{ __('Export CSV') }}</a>
                <button onclick="window.print()" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">{{ __('Print') }}</button>
            </div>
        </div>
    </x-slot>

    <style>
        @media print {
            .report-card,
            .report-block {
                break-inside: avoid;
            }

            .report-print-title {
                display: block !important;
            }

            .payment-mask,
            .payment-toggle {
                display: none !important;
            }

            .payment-amount {
                display: inline !important;
            }
        }
    </style>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="hidden report-print-title">
                <h1 class="text-2xl font-bold text-gray-900">{{ __('Reports') }}</h1>
                <p class="text-sm text-gray-600 mt-1">{{ __(':period report from :start to :end', ['period' => ucfirst($period), 'start' => $rangeStart->format('Y-m-d H:i'), 'end' => $rangeEnd->format('Y-m-d H:i')]) }}</p>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 print:hidden">
                <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    <div>
                        <x-input-label for="period" :value="__('Period')" />
                        <select id="period" name="period" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="daily" @selected($period === 'daily')>{{ __('Daily') }}</option>
                            <option value="weekly" @selected($period === 'weekly')>{{ __('Weekly') }}</option>
                            <option value="monthly" @selected($period === 'monthly')>{{ __('Monthly') }}</option>
                            <option value="yearly" @selected($period === 'yearly')>{{ __('Yearly') }}</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="date" :value="__('Anchor Date')" />
                        <x-text-input id="date" name="date" type="date" class="mt-1 block w-full" :value="$anchorDate" />
                    </div>
                    <div class="md:col-span-2 flex gap-2">
                        <x-primary-button>{{ __('Apply') }}</x-primary-button>
                        <a href="{{ route('reports.index') }}" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">{{ __('Reset') }}</a>
                    </div>
                </form>
            </div>

            <div class="text-sm text-gray-600">
                {{ __('Showing') }} <span class="font-semibold">{{ ucfirst($period) }}</span> {{ __('report from') }}
                <span class="font-semibold">{{ $rangeStart->format('Y-m-d H:i') }}</span>
                {{ __('to') }}
                <span class="font-semibold">{{ $rangeEnd->format('Y-m-d H:i') }}</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-4 report-card">
                    <p class="text-xs uppercase text-gray-500">{{ __('Requests Created') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($requestsCreated) }}</p>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg p-4 report-card">
                    <p class="text-xs uppercase text-gray-500">{{ __('Closed Jobs') }}</p>
                    <p class="mt-1 text-2xl font-bold text-indigo-700">{{ number_format($closedJobs) }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4 report-card">
                    <p class="text-xs uppercase text-gray-500">{{ __('Invoices Issued') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($invoicesIssued) }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4 report-card" x-data="{ showAmount: false }">
                    <p class="text-xs uppercase text-gray-500">{{ __('Payments Received') }}</p>
                    <div class="mt-1 flex items-center gap-2">
                        <p class="text-2xl font-bold text-gray-900 payment-amount" x-show="showAmount">ETB {{ number_format($paymentsReceivedAmount, 2) }}</p>
                        <p class="text-2xl font-bold text-gray-400 payment-mask" x-show="!showAmount">ETB ******</p>
                        <button
                            type="button"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-md text-indigo-600 hover:bg-indigo-50 hover:text-indigo-800 payment-toggle"
                            @click="showAmount = !showAmount"
                            :title="showAmount ? '{{ __('Hide amount') }}' : '{{ __('Show amount') }}'"
                            :aria-label="showAmount ? '{{ __('Hide amount') }}' : '{{ __('Show amount') }}'"
                        >
                            <svg x-show="!showAmount" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg x-show="showAmount" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.77 21.77 0 0 1 5.06-5.94"></path>
                                <path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.8 21.8 0 0 1-3.17 4.86"></path>
                                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">{{ __(':count paid invoices', ['count' => number_format($paymentsReceivedCount)]) }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4 report-card">
                    <p class="text-xs uppercase text-gray-500">{{ __('Customer Feedback') }}</p>
                    <p class="mt-1 text-2xl font-bold text-amber-700">{{ number_format($feedbackCount) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ __('Avg rating') }}: {{ $feedbackCount > 0 ? number_format($averageRating, 1) : '0.0' }}/5</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg report-block">
                    <div class="p-6">
                        <h3 class="font-semibold text-gray-800">{{ __('Closed Jobs') }}</h3>
                        <div class="mt-4 space-y-3">
                            @forelse ($closedRequests as $requestItem)
                                <div class="rounded-md border border-gray-200 p-3 text-sm">
                                    <div class="flex items-center justify-between gap-2">
                                        <a href="{{ route('service-requests.show', $requestItem) }}" class="font-semibold text-indigo-600 hover:text-indigo-800 print:text-gray-900 print:no-underline">Request #{{ $requestItem->id }}</a>
                                        <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">{{ str_replace('_', ' ', ucfirst($requestItem->status)) }}</span>
                                    </div>
                                    <p class="mt-1 text-gray-700">{{ $requestItem->customer?->name }} | {{ $requestItem->vehicle_plate }}</p>
                                    <p class="text-xs text-gray-500">{{ __('Mechanic') }}: {{ $requestItem->mechanic?->name ?? '-' }}</p>
                                    <p class="text-xs text-gray-500">{{ __('Updated') }}: {{ optional($requestItem->updated_at)->format('Y-m-d H:i') }}</p>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500">{{ __('No closed jobs in this period.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg report-block">
                    <div class="p-6">
                        <h3 class="font-semibold text-gray-800">{{ __('Paid Invoices') }}</h3>
                        <div class="mt-4 space-y-3">
                            @forelse ($paidInvoices as $invoice)
                                <div class="rounded-md border border-gray-200 p-3 text-sm">
                                    <div class="flex items-center justify-between gap-2">
                                        <a href="{{ route('receipts.show', $invoice) }}" class="font-semibold text-indigo-600 hover:text-indigo-800 print:text-gray-900 print:no-underline">{{ $invoice->receipt_number ?? __('Receipt') }}</a>
                                        <span class="font-semibold text-gray-900">ETB {{ number_format((float) $invoice->total_amount, 2) }}</span>
                                    </div>
                                    <p class="mt-1 text-gray-700">Request #{{ $invoice->service_request_id }} | {{ $invoice->serviceRequest?->customer?->name }} | {{ $invoice->serviceRequest?->vehicle_plate }}</p>
                                    <p class="text-xs text-gray-500">{{ __('Paid') }}: {{ optional($invoice->paid_at)->format('Y-m-d H:i') }} @if($invoice->paymentReceiver) {{ __('by') }} {{ $invoice->paymentReceiver->name }} @endif</p>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500">{{ __('No paid invoices in this period.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg report-block">
                <div class="p-6">
                    <h3 class="font-semibold text-gray-800">{{ __('Recent Customer Feedback') }}</h3>
                    <div class="mt-4 space-y-3">
                        @forelse ($recentFeedback as $feedbackItem)
                            <div class="rounded-md border border-gray-200 p-3 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <a href="{{ route('service-requests.show', $feedbackItem->serviceRequest) }}" class="font-semibold text-indigo-600 hover:text-indigo-800 print:text-gray-900 print:no-underline">Request #{{ $feedbackItem->service_request_id }}</a>
                                    <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">{{ $feedbackItem->rating }}/5</span>
                                </div>
                                <p class="mt-1 text-gray-700">{{ $feedbackItem->customer?->name ?? '-' }} | {{ $feedbackItem->serviceRequest?->vehicle_plate ?? '-' }}</p>
                                @if ($feedbackItem->comment)
                                    <p class="mt-1 text-gray-600 whitespace-pre-wrap">{{ $feedbackItem->comment }}</p>
                                @endif
                                <p class="text-xs text-gray-500 mt-1">{{ optional($feedbackItem->created_at)->format('Y-m-d H:i') }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">{{ __('No customer feedback in this period.') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>


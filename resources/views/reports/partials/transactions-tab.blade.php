@php
    $fmtMoney = static fn (float $n): string => 'ETB '.number_format($n, 2);
    $collectionRate = $invoicesIssued > 0 ? round(($paymentsReceivedCount / $invoicesIssued) * 100, 1) : 0;
    $revMom = $monthlyComparisonData['revenue'] ?? ['current' => 0.0, 'previous' => 0.0, 'change' => 0.0];
@endphp

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="min-h-screen bg-gradient-to-b from-slate-50 via-white to-slate-50/80 py-8">
    <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
        <section id="financial-summary" class="scroll-mt-6 space-y-6">
            <div>
                <h3 class="text-lg font-bold text-slate-900">{{ __('Financial reports') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ __('Choose a period for revenue and collection metrics. Operational charts stay on Overview.') }}</p>
            </div>

            <div class="rounded-2xl border border-teal-100 bg-gradient-to-br from-white to-teal-50/40 p-4 shadow-sm ring-1 ring-teal-900/5 sm:p-6">
                <form method="GET" action="{{ route('reports.index') }}" id="reportFinancialFilter" class="space-y-5">
                    <input type="hidden" name="tab" value="transactions">
                    <div class="hidden sm:block">
                        <p class="mb-2 text-sm font-medium text-slate-700">{{ __('Quick ranges') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach (['today' => __('Today'), 'last30Days' => __('Last 30 Days'), 'thisMonth' => __('This Month'), 'thisYear' => __('This Year')] as $preset => $label)
                                <button type="button" onclick="setFinancialDateRange('{{ $preset }}')" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-teal-400 hover:text-teal-800">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 sm:items-end">
                        <div>
                            <label for="fin_start_date" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Start') }}</label>
                            <input id="fin_start_date" name="start_date" type="date" value="{{ $startDate }}" class="mt-1 block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                        </div>
                        <div>
                            <label for="fin_end_date" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('End') }}</label>
                            <input id="fin_end_date" name="end_date" type="date" value="{{ $endDate }}" class="mt-1 block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-teal-600 px-4 py-2 text-sm font-bold text-white hover:bg-teal-700">{{ __('Apply') }}</button>
                            <a href="{{ route('reports.index', ['tab' => 'transactions']) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('Reset') }}</a>
                        </div>
                    </div>
                </form>
            </div>

            <p class="text-sm text-slate-600">
                {{ __('Period') }}:
                <span class="font-semibold tabular-nums">{{ $rangeStart->format('Y-m-d') }}</span>
                →
                <span class="font-semibold tabular-nums">{{ $rangeEnd->format('Y-m-d') }}</span>
            </p>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" x-data="{ show: false }">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ __('Revenue (period)') }}</p>
                    <div class="mt-2 flex items-center justify-between gap-2">
                        <p class="text-xl font-bold text-teal-700 tabular-nums" x-show="show">{{ $fmtMoney($paymentsReceivedAmount) }}</p>
                        <p class="text-xl font-bold text-slate-300 tabular-nums" x-show="!show">{{ __('ETB') }} ••••</p>
                        <button type="button" class="shrink-0 rounded-md p-1 text-teal-600 hover:bg-teal-50" @click="show = !show" :aria-label="show ? '{{ __('Hide') }}' : '{{ __('Show') }}'">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ __('Paid in range') }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ __('Paid invoices') }}</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ number_format($paymentsReceivedCount) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ __('In selected period') }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ __('Invoices issued') }}</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ number_format($invoicesIssued) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ __('In selected period') }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ __('Collection rate') }}</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ number_format($collectionRate, 1) }}%</p>
                    <p class="mt-1 text-xs text-slate-500">{{ __('Paid ÷ issued') }}</p>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-1" x-data="{ show: false }">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ __('All-time revenue') }}</p>
                    <div class="mt-2 flex items-center justify-between">
                        <p class="text-lg font-bold text-slate-900 tabular-nums" x-show="show">{{ $fmtMoney((float) ($totalSummaryData['totalRevenue'] ?? 0)) }}</p>
                        <p class="text-lg font-bold text-slate-300 tabular-nums" x-show="!show">{{ __('ETB') }} ••••</p>
                        <button type="button" class="rounded-md p-1 text-teal-600 hover:bg-teal-50" @click="show = !show"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg></button>
                    </div>
                </div>
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50/50 p-5 shadow-sm lg:col-span-2">
                    <p class="text-xs font-bold uppercase tracking-wide text-indigo-800">{{ __('Month vs previous (calendar months)') }}</p>
                    <div class="mt-3 flex flex-wrap gap-6 text-sm">
                        <div>
                            <span class="text-slate-500">{{ __('This month') }}</span>
                            <p class="text-lg font-bold text-indigo-900 tabular-nums">{{ $fmtMoney((float) $revMom['current']) }}</p>
                        </div>
                        <div>
                            <span class="text-slate-500">{{ __('Prior month') }}</span>
                            <p class="text-lg font-bold text-slate-700 tabular-nums">{{ $fmtMoney((float) $revMom['previous']) }}</p>
                        </div>
                        <div>
                            <span class="text-slate-500">{{ __('Change') }}</span>
                            <p class="text-lg font-bold {{ ($revMom['change'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }} tabular-nums">{{ ($revMom['change'] ?? 0) >= 0 ? '+' : '' }}{{ number_format((float) ($revMom['change'] ?? 0), 1) }}%</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm ring-1 ring-slate-900/5">
                <h4 class="text-base font-bold text-slate-900">{{ __('Revenue trend') }}</h4>
                <p class="mt-1 text-xs text-slate-500">{{ __('Paid invoices per day in range') }}</p>
                <div class="relative mt-4 h-72 w-full">
                    <canvas id="revenueFinancialChart"></canvas>
                </div>
            </div>
        </section>

        <div class="border-t border-slate-200 pt-2">
            <p class="text-sm font-bold text-slate-800">{{ __('Payments & payout settings') }}</p>
        </div>

        <nav class="flex flex-wrap gap-2 print:hidden" aria-label="{{ __('Page sections') }}">
            <a href="#financial-summary" class="inline-flex items-center rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">{{ __('Financial') }}</a>
            <a href="#payment-history" class="inline-flex items-center rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">{{ __('History') }}</a>
            @if ($pendingProofInvoices->isNotEmpty())
                <a href="#pending-review" class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-900 shadow-sm transition hover:bg-amber-100">
                    {{ __('Queue') }}
                    <span class="rounded-full bg-amber-200 px-1.5 py-0 text-[10px] tabular-nums">{{ $stats['pending_review'] }}</span>
                </a>
            @endif
            <a href="#payment-accounts" class="inline-flex items-center rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">{{ __('Accounts') }}</a>
        </nav>

        @if (session('status') === 'payment-methods-updated')
            <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 shadow-sm">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700" aria-hidden="true">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </span>
                <span class="font-medium">{{ __('Accounts updated.') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 shadow-sm">
                {{ __('Check the Accounts section below.') }}
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm ring-1 ring-slate-900/5 transition hover:border-teal-200/80">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Paid') }}</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums tracking-tight text-slate-900">{{ number_format($stats['paid_count']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ __('invoices') }}</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-600" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
            </div>
            <div class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm ring-1 ring-slate-900/5 transition hover:border-teal-200/80">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Volume') }}</p>
                        <p class="mt-2 text-2xl font-bold tabular-nums tracking-tight text-slate-900 sm:text-3xl">{{ $fmtMoney($stats['paid_volume']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ __('all paid') }}</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-600" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
            </div>
            <div class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm ring-1 ring-slate-900/5 transition hover:border-amber-200/80">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Queue') }}</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums tracking-tight text-slate-900">{{ number_format($stats['pending_review']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ __('proof pending') }}</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
            </div>
        </div>

        <section id="payment-history" class="scroll-mt-6">
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm ring-1 ring-slate-900/5">
                <div class="flex flex-col gap-1 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-600 text-white shadow-sm" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ __('Payment history') }}</h3>
                            <p class="text-xs text-slate-500">{{ __('Newest first') }}</p>
                        </div>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead>
                            <tr class="bg-slate-50/90">
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Date') }}</th>
                                <th scope="col" class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Customer') }}</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Amount') }}</th>
                                <th scope="col" class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Method') }}</th>
                                <th scope="col" class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Ref.') }}</th>
                                <th scope="col" class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('By') }}</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Req.') }}</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Rcpt.') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($paidInvoices as $invoice)
                                @php
                                    $methodKey = (string) ($invoice->payment_method ?? '');
                                    $methodLabel = $paymentMethodLabels[$methodKey] ?? \Illuminate\Support\Str::headline(str_replace('_', ' ', $methodKey));
                                    $isChapa = $invoice->chapa_paid_verified_at !== null || filled($invoice->chapa_tx_ref);
                                    $recordedBy = $isChapa
                                        ? __('Chapa')
                                        : ($invoice->paymentReceiver?->name ?? '—');
                                @endphp
                                <tr class="transition hover:bg-teal-50/40">
                                    <td class="whitespace-nowrap px-4 py-3.5 text-slate-700 tabular-nums">
                                        {{ optional($invoice->paid_at)->timezone(config('app.timezone'))->format('M j, Y') }}<br>
                                        <span class="text-xs text-slate-400">{{ optional($invoice->paid_at)->timezone(config('app.timezone'))->format('H:i') }}</span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="font-semibold text-slate-900">{{ $invoice->serviceRequest?->customer?->name ?? '—' }}</div>
                                        @if ($invoice->serviceRequest?->customer?->phone)
                                            <div class="text-xs text-slate-500">{{ $invoice->serviceRequest->customer->phone }}</div>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-right font-bold tabular-nums text-slate-900">{{ $fmtMoney((float) $invoice->total_amount) }}</td>
                                    <td class="px-4 py-3.5">
                                        @if ($isChapa)
                                            <span class="inline-flex items-center rounded-full bg-violet-100 px-2.5 py-0.5 text-xs font-semibold text-violet-800">{{ __('Online') }}</span>
                                        @else
                                            <span class="inline-flex max-w-[11rem] truncate rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-800" title="{{ $methodLabel }}">{{ $methodLabel }}</span>
                                        @endif
                                    </td>
                                    <td class="max-w-[8rem] truncate px-4 py-3.5 text-xs text-slate-600" title="{{ $invoice->payment_reference }}">{{ $invoice->payment_reference ?: '—' }}</td>
                                    <td class="max-w-[7rem] truncate px-4 py-3.5 text-xs font-medium text-slate-700" title="{{ $recordedBy }}">{{ $recordedBy }}</td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        @if ($invoice->service_request_id)
                                            <a href="{{ route('service-requests.show', $invoice->service_request_id) }}" class="font-semibold text-teal-600 hover:text-teal-800">#{{ $invoice->service_request_id }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        @if ($invoice->receipt_number)
                                            <a href="{{ route('receipts.show', $invoice) }}" class="text-xs font-semibold text-teal-600 hover:text-teal-800">{{ $invoice->receipt_number }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-16 text-center">
                                        <div class="mx-auto flex max-w-sm flex-col items-center gap-2">
                                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400" aria-hidden="true">
                                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4m16 0h-2M4 13h2"/></svg>
                                            </span>
                                            <p class="text-sm font-medium text-slate-600">{{ __('No payments yet') }}</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($paidInvoices->hasPages())
                    <div class="border-t border-slate-100 bg-slate-50/50 px-4 py-3">
                        {{ $paidInvoices->links() }}
                    </div>
                @endif
            </div>
        </section>

        @if ($pendingProofInvoices->isNotEmpty())
            <section id="pending-review" class="scroll-mt-6">
                <div class="overflow-hidden rounded-2xl border border-amber-200/80 bg-gradient-to-b from-amber-50/50 to-white shadow-sm ring-1 ring-amber-900/5">
                    <div class="flex items-center gap-3 border-b border-amber-100/80 px-5 py-4">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-500 text-white shadow-sm" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-amber-950">{{ __('Proof queue') }}</h3>
                            <p class="text-xs text-amber-800/80">{{ __('Open request to approve') }}</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-amber-100 text-sm">
                            <thead>
                                <tr class="bg-amber-100/40">
                                    <th class="whitespace-nowrap px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-amber-900/80">{{ __('In') }}</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-amber-900/80">{{ __('Customer') }}</th>
                                    <th class="whitespace-nowrap px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-amber-900/80">{{ __('Amt.') }}</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-amber-900/80">{{ __('Method') }}</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-amber-900/80">{{ __('Ref.') }}</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-amber-900/80">{{ __('Req.') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-amber-50 bg-white">
                                @foreach ($pendingProofInvoices as $invoice)
                                    @php
                                        $pendingMethod = (string) ($invoice->customer_payment_method ?? '');
                                        $pendingLabel = $paymentMethodLabels[$pendingMethod] ?? \Illuminate\Support\Str::headline(str_replace('_', ' ', $pendingMethod));
                                    @endphp
                                    <tr class="hover:bg-amber-50/30">
                                        <td class="whitespace-nowrap px-4 py-3.5 text-slate-700 tabular-nums">
                                            {{ optional($invoice->customer_payment_submitted_at)->timezone(config('app.timezone'))->format('M j H:i') ?? '—' }}
                                        </td>
                                        <td class="px-4 py-3.5 font-semibold text-slate-900">{{ $invoice->serviceRequest?->customer?->name ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-4 py-3.5 text-right font-bold tabular-nums text-slate-900">{{ $fmtMoney((float) $invoice->total_amount) }}</td>
                                        <td class="px-4 py-3.5"><span class="inline-flex max-w-[11rem] truncate rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">{{ $pendingLabel }}</span></td>
                                        <td class="max-w-[8rem] truncate px-4 py-3.5 text-xs text-slate-600">{{ $invoice->customer_payment_reference ?: '—' }}</td>
                                        <td class="px-4 py-3.5">
                                            <a href="{{ route('service-requests.show', $invoice->service_request_id) }}" class="inline-flex items-center gap-1 rounded-lg bg-teal-600 px-2.5 py-1 text-xs font-bold text-white shadow-sm hover:bg-teal-700">{{ __('Open') }} <span class="opacity-90">#{{ $invoice->service_request_id }}</span></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif

        <section id="payment-accounts" class="scroll-mt-6 pb-4">
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm ring-1 ring-slate-900/5">
                <div class="flex flex-col gap-1 border-b border-slate-100 bg-gradient-to-r from-teal-50/80 to-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-white shadow-sm" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ __('Payout details') }}</h3>
                            <p class="text-xs text-slate-500">{{ __('Customer UI · receptionist list') }}</p>
                        </div>
                    </div>
                </div>

                <form method="post" action="{{ route('admin.transactions.payment-methods.update') }}" class="p-5 sm:p-6">
                    @csrf
                    @method('PUT')

                    <p class="mb-6 rounded-xl bg-slate-50 px-3 py-2 text-center text-xs text-slate-600">
                        {{ __('Blank number = hidden from customer picker only') }}
                    </p>

                    <div class="grid gap-5 lg:grid-cols-2">
                        @foreach ($methods as $key => $method)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/40 p-4 shadow-sm ring-1 ring-slate-900/5 transition hover:border-teal-200/60">
                                <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/80 pb-3">
                                    <span class="text-sm font-bold text-slate-900">{{ $method['label'] }}</span>
                                    <code class="rounded-md bg-slate-200/60 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ $key }}</code>
                                </div>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500" for="label-{{ $key }}">{{ __('Name') }}</label>
                                        <input id="label-{{ $key }}" name="methods[{{ $key }}][label]" type="text" value="{{ old('methods.'.$key.'.label', $method['label']) }}" required class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                        @error('methods.'.$key.'.label')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500" for="type-{{ $key }}">{{ __('Type') }}</label>
                                        <input id="type-{{ $key }}" name="methods[{{ $key }}][type]" type="text" value="{{ old('methods.'.$key.'.type', $method['type']) }}" required class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                        @error('methods.'.$key.'.type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500" for="icon-{{ $key }}">{{ __('Icon') }}</label>
                                        <select id="icon-{{ $key }}" name="methods[{{ $key }}][icon]" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                            <option value="" @selected(old('methods.'.$key.'.icon', $method['icon'] ?? '') === '' || old('methods.'.$key.'.icon', $method['icon'] ?? '') === null)>{{ __('Default') }}</option>
                                            <option value="bank" @selected(old('methods.'.$key.'.icon', $method['icon'] ?? '') === 'bank')>{{ __('Bank') }}</option>
                                            <option value="phone" @selected(old('methods.'.$key.'.icon', $method['icon'] ?? '') === 'phone')>{{ __('Mobile') }}</option>
                                        </select>
                                        @error('methods.'.$key.'.icon')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500" for="account_name-{{ $key }}">{{ __('Acct. name') }}</label>
                                        <input id="account_name-{{ $key }}" name="methods[{{ $key }}][account_name]" type="text" value="{{ old('methods.'.$key.'.account_name', $method['account_name'] ?? '') }}" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                        @error('methods.'.$key.'.account_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500" for="account_number-{{ $key }}">{{ __('Number') }}</label>
                                        <input id="account_number-{{ $key }}" name="methods[{{ $key }}][account_number]" type="text" value="{{ old('methods.'.$key.'.account_number', $method['account_number'] ?? '') }}" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                        @error('methods.'.$key.'.account_number')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-8 flex justify-end border-t border-slate-100 pt-6">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-teal-600/20 transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            {{ __('Save accounts') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>

<script>
    function setFinancialDateRange(preset) {
        const today = new Date();
        const startDateInput = document.getElementById('fin_start_date');
        const endDateInput = document.getElementById('fin_end_date');
        let startDate, endDate;
        switch (preset) {
            case 'today':
                startDate = new Date(today);
                endDate = new Date(today);
                break;
            case 'last30Days':
                startDate = new Date(today);
                startDate.setDate(startDate.getDate() - 30);
                endDate = new Date(today);
                break;
            case 'thisMonth':
                startDate = new Date(today.getFullYear(), today.getMonth(), 1);
                endDate = new Date(today);
                break;
            case 'thisYear':
                startDate = new Date(today.getFullYear(), 0, 1);
                endDate = new Date(today);
                break;
            default:
                return;
        }
        startDateInput.value = startDate.toISOString().split('T')[0];
        endDateInput.value = endDate.toISOString().split('T')[0];
        document.getElementById('reportFinancialFilter').submit();
    }

    const revenueFinancialCtx = document.getElementById('revenueFinancialChart').getContext('2d');
    new Chart(revenueFinancialCtx, {
        type: 'line',
        data: {
            labels: @json($revenueChartData['labels']),
            datasets: [{
                label: '{{ __('Revenue (:currency)', ['currency' => __('ETB')]) }}',
                data: @json($revenueChartData['revenue']),
                borderColor: '#0d9488',
                backgroundColor: 'rgba(13, 148, 136, 0.12)',
                tension: 0.4,
                fill: true
            }, {
                label: '{{ __('Paid count') }}',
                data: @json($revenueChartData['count']),
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.08)',
                tension: 0.4,
                fill: true,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: { display: true, text: '{{ __('ETB') }}' }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: { display: true, text: '{{ __('Count') }}' },
                    grid: { drawOnChartArea: false }
                }
            }
        }
    });
</script>

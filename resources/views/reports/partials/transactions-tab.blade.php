@php
    $fmtMoney = static fn (float $n): string => 'ETB '.number_format($n, 2);
    $collectionRate = $invoicesIssued > 0 ? round(($paymentsReceivedCount / $invoicesIssued) * 100, 1) : 0;
    $revMom = $monthlyComparisonData['revenue'] ?? ['current' => 0.0, 'previous' => 0.0, 'change' => 0.0];

    $today = now()->toDateString();
    $weekStart = now()->startOfWeek(\Carbon\Carbon::SUNDAY)->toDateString();
    $monthStart = now()->startOfMonth()->toDateString();
    $yearStart = now()->startOfYear()->toDateString();

    $activePreset = match(true) {
        $isAllTime => 'allTime',
        ($startDate ?? null) === $today && ($endDate ?? null) === $today => 'daily',
        ($startDate ?? null) === $weekStart && ($endDate ?? null) === $today => 'weekly',
        ($startDate ?? null) === $monthStart && ($endDate ?? null) === $today => 'monthly',
        ($startDate ?? null) === $yearStart && ($endDate ?? null) === $today => 'yearly',
        default => null,
    };
@endphp

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="min-h-screen bg-gradient-to-b from-slate-50 via-white to-slate-50/80 py-8">
    <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
        <section id="financial-summary" class="scroll-mt-6 space-y-6">

            <div class="rounded-2xl border border-teal-100 bg-gradient-to-br from-white to-teal-50/40 p-4 shadow-sm ring-1 ring-teal-900/5 print:hidden">
                <form method="GET" action="{{ route('reports.index') }}" id="reportFinancialFilter">
                    <input type="hidden" name="tab" value="transactions">

                    {{-- Mobile: two rows. Desktop: single row --}}
                    <div class="flex flex-wrap items-end gap-2">
                        {{-- Preset buttons --}}
                        <div class="flex flex-wrap gap-2 w-full sm:w-auto">
                            <button type="button" onclick="setFinancialDateRange('allTime')" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:border-teal-400 hover:text-teal-800 {{ $activePreset === 'allTime' ? 'border-teal-500 bg-teal-50 text-teal-700' : 'border-slate-200 bg-white text-slate-700' }}">
                                {{ __('All Time') }}
                            </button>
                            <button type="button" onclick="setFinancialDateRange('daily')" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:border-teal-400 hover:text-teal-800 {{ $activePreset === 'daily' ? 'border-teal-500 bg-teal-50 text-teal-700' : 'border-slate-200 bg-white text-slate-700' }}">
                                {{ __('Daily') }}
                            </button>
                            <button type="button" onclick="setFinancialDateRange('weekly')" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:border-teal-400 hover:text-teal-800 {{ $activePreset === 'weekly' ? 'border-teal-500 bg-teal-50 text-teal-700' : 'border-slate-200 bg-white text-slate-700' }}">
                                {{ __('Weekly') }}
                            </button>
                            <button type="button" onclick="setFinancialDateRange('monthly')" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:border-teal-400 hover:text-teal-800 {{ $activePreset === 'monthly' ? 'border-teal-500 bg-teal-50 text-teal-700' : 'border-slate-200 bg-white text-slate-700' }}">
                                {{ __('Monthly') }}
                            </button>
                            <button type="button" onclick="setFinancialDateRange('yearly')" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:border-teal-400 hover:text-teal-800 {{ $activePreset === 'yearly' ? 'border-teal-500 bg-teal-50 text-teal-700' : 'border-slate-200 bg-white text-slate-700' }}">
                                {{ __('Yearly') }}
                            </button>
                        </div>

                        {{-- Divider (desktop only) --}}
                        <div class="hidden sm:block h-6 w-px bg-slate-200 self-center mx-1"></div>

                        {{-- Date inputs + actions --}}
                        <div class="flex flex-wrap items-end gap-2 w-full sm:w-auto">
                            <div>
                                <label for="fin_start_date" class="block sm:hidden text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('From') }}</label>
                                <input id="fin_start_date" name="start_date" type="date" value="{{ $isAllTime ? '' : $startDate }}" class="mt-1 block rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                            </div>
                            <div>
                                <label for="fin_end_date" class="block sm:hidden text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('To') }}</label>
                                <input id="fin_end_date" name="end_date" type="date" value="{{ $isAllTime ? '' : $endDate }}" class="mt-1 block rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-teal-600 px-4 py-2 text-sm font-bold text-white hover:bg-teal-700">{{ __('Apply') }}</button>
                                <a href="{{ route('reports.index', ['tab' => 'transactions']) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('Reset') }}</a>
                            </div>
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

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm ring-1 ring-slate-900/5">
                <h4 class="text-base font-bold text-slate-900">{{ __('Revenue trend') }}</h4>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $revenueChartData['grouping'] === 'monthly' ? __('Revenue per month in range') : __('Revenue per day in range') }}
                </p>
                <div class="relative mt-4 h-72 w-full">
                    <canvas id="revenueFinancialChart"></canvas>
                </div>
            </div>
        </section>

        <section id="payment-history" class="scroll-mt-6">
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm ring-1 ring-slate-900/5">
                <div class="flex flex-col gap-1 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-600 text-white shadow-sm" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ __('Payment history') }}</h3>
                            <p class="text-xs text-slate-500">{{ __('Newest first · filtered to selected period') }}</p>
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
                                <th scope="col" class="hidden sm:table-cell px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Ref.') }}</th>
                                <th scope="col" class="hidden sm:table-cell px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('By') }}</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Req.') }}</th>
                                <th scope="col" class="hidden sm:table-cell whitespace-nowrap px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Rcpt.') }}</th>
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
                                    <td class="max-w-[8rem] truncate hidden sm:table-cell px-4 py-3.5 text-xs text-slate-600" title="{{ $invoice->payment_reference }}">{{ $invoice->payment_reference ?: '—' }}</td>
                                    <td class="max-w-[7rem] truncate hidden sm:table-cell px-4 py-3.5 text-xs font-medium text-slate-700" title="{{ $recordedBy }}">{{ $recordedBy }}</td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        @if ($invoice->service_request_id)
                                            <a href="{{ route('service-requests.show', $invoice->service_request_id) }}" class="font-semibold text-teal-600 hover:text-teal-800">#{{ $invoice->service_request_id }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="hidden sm:table-cell whitespace-nowrap px-4 py-3.5">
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

    </div>
</div>

<script>
    function setFinancialDateRange(preset) {
        const today = new Date();
        const startDateInput = document.getElementById('fin_start_date');
        const endDateInput = document.getElementById('fin_end_date');
        const form = document.getElementById('reportFinancialFilter');

        if (preset === 'allTime') {
            startDateInput.value = '';
            endDateInput.value = '';
            let allTimeInput = form.querySelector('input[name="all_time"]');
            if (!allTimeInput) {
                allTimeInput = document.createElement('input');
                allTimeInput.type = 'hidden';
                allTimeInput.name = 'all_time';
                form.appendChild(allTimeInput);
            }
            allTimeInput.value = '1';
            form.submit();
            return;
        }

        // Remove all_time param for any specific range
        const existingAllTime = form.querySelector('input[name="all_time"]');
        if (existingAllTime) existingAllTime.remove();

        let startDate, endDate;
        switch (preset) {
            case 'daily':
                startDate = new Date(today);
                endDate = new Date(today);
                break;
            case 'weekly':
                startDate = new Date(today);
                startDate.setDate(startDate.getDate() - today.getDay());
                endDate = new Date(today);
                break;
            case 'monthly':
                startDate = new Date(today.getFullYear(), today.getMonth(), 1);
                endDate = new Date(today);
                break;
            case 'yearly':
                startDate = new Date(today.getFullYear(), 0, 1);
                endDate = new Date(today);
                break;
            default:
                return;
        }
        startDateInput.value = startDate.toISOString().split('T')[0];
        endDateInput.value = endDate.toISOString().split('T')[0];
        form.submit();
    }

    const revenueFinancialCtx = document.getElementById('revenueFinancialChart').getContext('2d');
    const revenueData = @json($revenueChartData['revenue']);

    if (revenueData.length === 0 || revenueData.every(v => v === 0)) {
        const container = document.getElementById('revenueFinancialChart').parentElement;
        container.innerHTML = '<div class="flex items-center justify-center h-full text-sm text-gray-400">{{ __('No revenue data for this period') }}</div>';
    } else {
        new Chart(revenueFinancialCtx, {
            type: 'line',
            data: {
                labels: @json($revenueChartData['labels']),
                datasets: [{
                    label: '{{ __('Revenue (:currency)', ['currency' => __('ETB')]) }}',
                    data: revenueData,
                    borderColor: '#0d9488',
                    backgroundColor: 'rgba(13, 148, 136, 0.12)',
                    tension: 0.4,
                    fill: true,
                    pointRadius: revenueData.length > 30 ? 0 : 3,
                    pointHoverRadius: 5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: '{{ __('ETB') }}' },
                        ticks: { precision: 0 }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ` ETB ${Number(ctx.parsed.y).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
                        }
                    }
                }
            }
        });
    }
</script>

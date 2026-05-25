@php
    $reportTab = $reportTab ?? 'overview';
    $isAllTime = $isAllTime ?? false;

    // Detect which preset is active based on the current date range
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
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Reports') }}</h2>
                <button onclick="window.print()" class="print:hidden inline-flex items-center gap-1.5 rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                    {{ __('Print') }}
                </button>
            </div>
            <nav class="flex flex-wrap gap-2 print:hidden" aria-label="{{ __('Report sections') }}">
                <a
                    href="{{ route('reports.index', array_merge(request()->only(['start_date', 'end_date', 'all_time']), ['tab' => 'overview'])) }}"
                    class="inline-flex items-center rounded-full px-4 py-2 text-sm font-semibold transition {{ $reportTab === 'overview' ? 'bg-teal-600 text-white shadow-md shadow-teal-600/25' : 'border border-slate-200 bg-white text-slate-700 hover:border-teal-300' }}"
                >{{ __('Operational') }}</a>
                <a
                    href="{{ route('reports.index', array_merge(request()->only(['start_date', 'end_date', 'all_time']), ['tab' => 'transactions'])) }}"
                    class="inline-flex items-center rounded-full px-4 py-2 text-sm font-semibold transition {{ $reportTab === 'transactions' ? 'bg-teal-600 text-white shadow-md shadow-teal-600/25' : 'border border-slate-200 bg-white text-slate-700 hover:border-teal-300' }}"
                >{{ __('Financial') }}</a>
            </nav>
        </div>
    </x-slot>

    @if ($reportTab === 'transactions')
        @include('reports.partials.transactions-tab')
    @else
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

            .chart-container {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }

        .chart-container {
            position: relative;
            height: 320px;
            margin: 1.5rem 0;
        }

        .kpi-card {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.15);
        }

        .kpi-positive {
            color: #10b981;
            font-weight: 600;
        }

        .kpi-negative {
            color: #ef4444;
            font-weight: 600;
        }

        .summary-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
        }

        .summary-card:hover {
            border-color: #d1d5db;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            transform: translateY(-1px);
        }

        .summary-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #10b981, #14b8a6, #0d9488);
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .summary-card:hover::before {
            opacity: 1;
        }

        .chart-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
            border: 1px solid #f3f4f6;
        }

        .chart-card:hover {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            transform: translateY(-2px);
        }

        .metric-label {
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #6b7280;
        }

        .metric-value {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1.2;
        }

        /* Mobile improvements */
        @media (max-width: 640px) {
            .metric-value {
                font-size: 1.25rem;
            }

            .summary-card {
                padding: 0.625rem;
                border-radius: 8px;
            }

            .metric-label {
                font-size: 0.65rem;
            }

            .chart-container {
                height: 250px;
                margin: 1rem 0;
            }
        }

        .preset-button {
            transition: all 0.2s ease;
            border-radius: 8px;
            font-weight: 500;
        }

        .preset-button:hover {
            background-color: #f0fdf4;
            border-color: #10b981;
            color: #059669;
            transform: translateY(-1px);
        }

        .preset-button:active {
            transform: translateY(0);
        }

        .filter-section {
            background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%);
            border: 1px solid #d1fae5;
            border-radius: 16px;
            box-shadow: 0 1px 3px 0 rgba(16, 185, 129, 0.1);
        }

        .date-input {
            border-radius: 8px;
            border: 1px solid #d1d5db;
            transition: all 0.2s ease;
        }

        .date-input:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .progress-bar {
            height: 8px;
            border-radius: 4px;
            background: #f3f4f6;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.8s ease;
        }

        .progress-fill.teal {
            background: linear-gradient(90deg, #10b981, #059669);
        }

        .progress-fill.blue {
            background: linear-gradient(90deg, #0ea5e9, #0284c7);
        }

        .progress-fill.amber {
            background: linear-gradient(90deg, #f59e0b, #d97706);
        }

        .progress-fill.purple {
            background: linear-gradient(90deg, #8b5cf6, #7c3aed);
        }

        .section-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 1rem;
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>

    <div class="py-3">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="hidden report-print-title">
                <h1 class="text-2xl font-bold text-gray-900">{{ __('Reports') }}</h1>
                <p class="text-sm text-gray-600 mt-1">{{ __('Report from :start to :end', ['start' => $rangeStart->format('Y-m-d H:i'), 'end' => $rangeEnd->format('Y-m-d H:i')]) }}</p>
            </div>



            <div class="rounded-2xl border border-teal-100 bg-gradient-to-br from-white to-teal-50/40 p-4 shadow-sm ring-1 ring-teal-900/5 print:hidden">
                <form method="GET" action="{{ route('reports.index') }}" id="reportFilter">
                    <input type="hidden" name="tab" value="overview">

                    {{-- Mobile: two rows. Desktop: single row --}}
                    <div class="flex flex-wrap items-end gap-2">
                        {{-- Preset buttons --}}
                        <div class="flex flex-wrap gap-2 w-full sm:w-auto">
                            <button type="button" onclick="setDateRange('allTime')" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:border-teal-400 hover:text-teal-800 {{ $activePreset === 'allTime' ? 'border-teal-500 bg-teal-50 text-teal-700' : 'border-slate-200 bg-white text-slate-700' }}">
                                {{ __('All Time') }}
                            </button>
                            <button type="button" onclick="setDateRange('daily')" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:border-teal-400 hover:text-teal-800 {{ $activePreset === 'daily' ? 'border-teal-500 bg-teal-50 text-teal-700' : 'border-slate-200 bg-white text-slate-700' }}">
                                {{ __('Daily') }}
                            </button>
                            <button type="button" onclick="setDateRange('weekly')" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:border-teal-400 hover:text-teal-800 {{ $activePreset === 'weekly' ? 'border-teal-500 bg-teal-50 text-teal-700' : 'border-slate-200 bg-white text-slate-700' }}">
                                {{ __('Weekly') }}
                            </button>
                            <button type="button" onclick="setDateRange('monthly')" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:border-teal-400 hover:text-teal-800 {{ $activePreset === 'monthly' ? 'border-teal-500 bg-teal-50 text-teal-700' : 'border-slate-200 bg-white text-slate-700' }}">
                                {{ __('Monthly') }}
                            </button>
                            <button type="button" onclick="setDateRange('yearly')" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:border-teal-400 hover:text-teal-800 {{ $activePreset === 'yearly' ? 'border-teal-500 bg-teal-50 text-teal-700' : 'border-slate-200 bg-white text-slate-700' }}">
                                {{ __('Yearly') }}
                            </button>
                        </div>

                        {{-- Divider (desktop only) --}}
                        <div class="hidden sm:block h-6 w-px bg-slate-200 self-center mx-1"></div>

                        {{-- Date inputs + actions --}}
                        <div class="flex flex-wrap items-end gap-2 w-full sm:w-auto">
                            <div>
                                <label for="start_date" class="block sm:hidden text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('From') }}</label>
                                <input id="start_date" name="start_date" type="date" value="{{ $isAllTime ? '' : $startDate }}" class="mt-1 block rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                            </div>
                            <div>
                                <label for="end_date" class="block sm:hidden text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('To') }}</label>
                                <input id="end_date" name="end_date" type="date" value="{{ $isAllTime ? '' : $endDate }}" class="mt-1 block rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-teal-600 px-4 py-2 text-sm font-bold text-white hover:bg-teal-700">{{ __('Apply') }}</button>
                                <a href="{{ route('reports.index', ['tab' => 'overview']) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('Reset') }}</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="text-sm text-gray-600 mb-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        @if ($isAllTime)
                            <span class="font-semibold">{{ __('All-time data') }}</span>
                            <span class="text-gray-400 ml-1">({{ __('from') }} {{ $rangeStart->format('M j, Y') }})</span>
                        @else
                            {{ __('Showing report from') }}
                            <span class="font-semibold">{{ $rangeStart->format('Y-m-d') }}</span>
                            {{ __('to') }}
                            <span class="font-semibold">{{ $rangeEnd->format('Y-m-d') }}</span>
                        @endif
                    </div>
                    @if (! $isAllTime)
                        <div class="text-xs text-gray-500">
                            {{ __('Duration') }}: <span class="font-semibold">{{ $rangeStart->diffForHumans($rangeEnd, true) }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3 mb-8 fade-in">
                <div class="summary-card">
                    <p class="metric-label">{{ __('Requests Created') }}</p>
                    <p class="metric-value text-gray-900">{{ number_format($requestsCreated) }}</p>
                </div>

                <div class="summary-card">
                    <p class="metric-label">{{ __('Closed Jobs') }}</p>
                    <p class="metric-value text-teal-600">{{ number_format($closedJobs) }}</p>
                </div>

                <div class="summary-card">
                    <p class="metric-label">{{ __('New Users') }}</p>
                    <p class="metric-value text-teal-600">{{ number_format($newUsers) }}</p>
                </div>
            </div>

            <!-- Charts: operations & satisfaction (financial charts are on the Transactions tab) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="chart-card p-6 fade-in">
                    <h3 class="section-title">{{ __('Service Request Status') }}</h3>
                    <div class="chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>

                <div class="chart-card p-6 fade-in">
                    <h3 class="section-title">{{ __('Customer Ratings Distribution') }}</h3>
                    <div class="chart-container">
                        <canvas id="ratingsChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="chart-card p-6 fade-in">
                    <h3 class="section-title">{{ __('User Registration Trend') }}</h3>
                    <div class="chart-container">
                        <canvas id="userRegistrationChart"></canvas>
                    </div>
                </div>

                <div class="chart-card p-6 fade-in">
                    <h3 class="section-title">{{ __('Performance Metrics') }}</h3>
                    <div class="space-y-6">
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-gray-700">{{ __('Closure Rate') }}</span>
                                <span class="font-bold text-gray-900">
                                    {{ $requestsCreated > 0 ? round(($closedJobs / $requestsCreated) * 100, 1) : 0 }}%
                                </span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill teal" style="width: {{ $requestsCreated > 0 ? min(($closedJobs / $requestsCreated) * 100, 100) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-gray-700">{{ __('Customer Satisfaction') }}</span>
                                <span class="font-bold text-gray-900">
                                    {{ $feedbackCount > 0 ? round(($averageRating / 5) * 100, 1) : 0 }}%
                                </span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill amber" style="width: {{ $feedbackCount > 0 ? min(($averageRating / 5) * 100, 100) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-gray-700">{{ __('User Growth Rate') }}</span>
                                <span class="font-bold text-gray-900">
                                    {{ $newUsers > 0 ? round(($newUsers / max($requestsCreated, 1)) * 100, 1) : 0 }}%
                                </span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill purple" style="width: {{ $newUsers > 0 ? min(($newUsers / max($requestsCreated, 1)) * 100, 100) : 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Set date range based on preset
        function setDateRange(preset) {
            const today = new Date();
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');

            // All Time: clear date inputs and submit with all_time=1
            if (preset === 'allTime') {
                startDateInput.value = '';
                endDateInput.value = '';
                const form = document.getElementById('reportFilter');
                let allTimeInput = form.querySelector('input[name="all_time"]');
                if (! allTimeInput) {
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
            const existingAllTime = document.querySelector('#reportFilter input[name="all_time"]');
            if (existingAllTime) existingAllTime.remove();

            let startDate, endDate;

            switch(preset) {
                case 'today':
                    startDate = new Date(today);
                    endDate = new Date(today);
                    break;
                case 'yesterday':
                    startDate = new Date(today);
                    startDate.setDate(startDate.getDate() - 1);
                    endDate = new Date(startDate);
                    break;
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
            }

            startDateInput.value = startDate.toISOString().split('T')[0];
            endDateInput.value = endDate.toISOString().split('T')[0];

            // Auto-submit form
            document.getElementById('reportFilter').submit();
        }

        // Service Request Status Distribution
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusLabels = @json($statusDistributionData['labels']);
        const statusData = @json($statusDistributionData['data']);

        if (statusData.length === 0 || statusData.every(v => v === 0)) {
            const container = document.getElementById('statusChart').parentElement;
            container.innerHTML = '<div class="flex items-center justify-center h-full text-sm text-gray-400">{{ __('No data for this period') }}</div>';
        } else {
            const statusPalette = [
                '#10b981', '#f59e0b', '#ef4444', '#6b7280', '#8b5cf6',
                '#0ea5e9', '#f97316', '#14b8a6', '#e11d48', '#84cc16'
            ];
            const statusColors = statusLabels.map((_, i) => statusPalette[i % statusPalette.length]);
            const statusTotal = statusData.reduce((a, b) => a + b, 0);

            const centerTotalPlugin = {
                id: 'centerTotal',
                beforeDraw(chart) {
                    const { ctx, chartArea: { top, bottom, left, right } } = chart;
                    const cx = (left + right) / 2;
                    const cy = (top + bottom) / 2;
                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillStyle = '#111827';
                    ctx.font = 'bold 24px sans-serif';
                    ctx.fillText(statusTotal, cx, cy - 8);
                    ctx.fillStyle = '#6b7280';
                    ctx.font = '12px sans-serif';
                    ctx.fillText('{{ __('Total') }}', cx, cy + 14);
                    ctx.restore();
                }
            };

            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: statusLabels.map((label, i) => `${label} (${statusData[i]})`),
                    datasets: [{
                        data: statusData,
                        backgroundColor: statusColors,
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '60%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 12,
                                font: { size: 12 }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: ctx => {
                                    const pct = statusTotal > 0 ? ((ctx.parsed / statusTotal) * 100).toFixed(1) : 0;
                                    return ` ${ctx.label.split(' (')[0]}: ${ctx.parsed} (${pct}%)`;
                                }
                            }
                        }
                    }
                },
                plugins: [centerTotalPlugin]
            });
        }

        // User Registration Trend Chart
        const userRegistrationCtx = document.getElementById('userRegistrationChart').getContext('2d');
        const userRegistrationData = @json($userRegistrationData['data']);
        const userRegistrationLabels = @json($userRegistrationData['labels']);
        const userRegistrationTotal = userRegistrationData.reduce((a, b) => a + b, 0);

        if (userRegistrationTotal === 0) {
            const container = document.getElementById('userRegistrationChart').parentElement;
            container.innerHTML = '<div class="flex items-center justify-center h-full text-sm text-gray-400">{{ __('No registrations for this period') }}</div>';
        } else {
            new Chart(userRegistrationCtx, {
                type: 'line',
                data: {
                    labels: userRegistrationLabels,
                    datasets: [{
                        label: '{{ __('New Users') }}',
                        data: userRegistrationData,
                        borderColor: '#14b8a6',
                        backgroundColor: 'rgba(20, 184, 166, 0.1)',
                        tension: 0.4,
                        fill: true,
                        pointRadius: userRegistrationData.length > 30 ? 0 : 3,
                        pointHoverRadius: 5,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        subtitle: {
                            display: true,
                            text: `{{ __('Total') }}: ${userRegistrationTotal} {{ __('users') }}`,
                            color: '#6b7280',
                            font: { size: 12 },
                            padding: { bottom: 8 }
                        },
                        tooltip: {
                            callbacks: {
                                label: ctx => ` ${ctx.parsed.y} {{ __('new users') }}`
                            }
                        }
                    }
                }
            });
        }

        // Customer Ratings Distribution
        const ratingsCtx = document.getElementById('ratingsChart').getContext('2d');
        const ratingsData = @json($ratingsDistributionData['data']);
        const ratingsTotal = ratingsData.reduce((a, b) => a + b, 0);
        const averageRating = {{ $feedbackCount > 0 ? number_format($averageRating, 2) : 0 }};

        if (ratingsTotal === 0) {
            const container = document.getElementById('ratingsChart').parentElement;
            container.innerHTML = '<div class="flex items-center justify-center h-full text-sm text-gray-400">{{ __('No ratings for this period') }}</div>';
        } else {
            new Chart(ratingsCtx, {
                type: 'bar',
                data: {
                    labels: ['★', '★★', '★★★', '★★★★', '★★★★★'],
                    datasets: [{
                        label: '{{ __('Ratings') }}',
                        data: ratingsData,
                        backgroundColor: [
                            '#ef4444',
                            '#f97316',
                            '#eab308',
                            '#84cc16',
                            '#10b981'
                        ],
                        borderWidth: 0,
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: (items) => {
                                    const stars = ['1 Star', '2 Stars', '3 Stars', '4 Stars', '5 Stars'];
                                    return stars[items[0].dataIndex];
                                },
                                label: ctx => {
                                    const pct = ratingsTotal > 0 ? ((ctx.parsed.y / ratingsTotal) * 100).toFixed(1) : 0;
                                    return ` ${ctx.parsed.y} ratings (${pct}%)`;
                                }
                            }
                        },
                        subtitle: {
                            display: true,
                            text: `{{ __('Average') }}: ${averageRating} / 5  ·  {{ __('Total') }}: ${ratingsTotal}`,
                            color: '#6b7280',
                            font: { size: 12 },
                            padding: { bottom: 8 }
                        }
                    }
                }
            });
        }
    </script>
    @endif
</x-app-layout>


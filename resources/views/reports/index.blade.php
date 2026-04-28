<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Reports') }}</h2>
            <div class="flex items-center gap-2 print:hidden">
                <button onclick="window.print()" class="inline-flex items-center rounded-md bg-teal-600 px-3 py-2 text-sm font-semibold text-white hover:bg-teal-700">{{ __('Print') }}</button>
            </div>
        </div>
    </x-slot>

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
                padding: 0.75rem;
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

            <!-- Total Summary Section (All-Time Metrics) -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">{{ __('All-Time Summary') }}</h3>
                <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div class="summary-card bg-slate-50 border-slate-200" x-data="{ showTotalRevenueAmount: false }">
                        <p class="metric-label text-gray-700">{{ __('Total Revenue') }}</p>
                        <div class="flex items-center justify-between min-h-[2.5rem]">
                            <p class="metric-value text-teal-600 flex-shrink-0" x-show="showTotalRevenueAmount">{{ __('ETB') }} {{ number_format($totalSummaryData['totalRevenue'], 2) }}</p>
                            <p class="metric-value text-gray-400 flex-shrink-0" x-show="!showTotalRevenueAmount">{{ __('ETB') }} ******</p>
                            <button
                                type="button"
                                class="inline-flex h-6 w-6 items-center justify-center rounded text-teal-600 hover:bg-teal-50 transition-colors flex-shrink-0"
                                @click="showTotalRevenueAmount = !showTotalRevenueAmount"
                                :title="showTotalRevenueAmount ? '{{ __('Hide amount') }}' : '{{ __('Show amount') }}'"
                            >
                                <svg x-show="!showTotalRevenueAmount" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg x-show="showTotalRevenueAmount" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.77 21.77 0 0 1 5.06-5.94"></path>
                                    <path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.8 21.8 0 0 1-3.17 4.86"></path>
                                    <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                            </button>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">{{ __('All time') }}</p>
                    </div>
                    
                    <div class="summary-card bg-slate-50 border-slate-200">
                        <p class="metric-label text-gray-700">{{ __('Total Customers') }}</p>
                        <p class="metric-value text-blue-600">{{ number_format($totalSummaryData['totalCustomers']) }}</p>
                        <p class="text-xs text-gray-500 mt-2">{{ __('Unique customers') }}</p>
                    </div>
                    
                    <div class="summary-card bg-slate-50 border-slate-200">
                        <p class="metric-label text-gray-700">{{ __('Total Requests') }}</p>
                        <p class="metric-value text-purple-600">{{ number_format($totalSummaryData['totalRequests']) }}</p>
                        <p class="text-xs text-gray-500 mt-2">{{ __('All service requests') }}</p>
                    </div>
                    
                    <div class="summary-card bg-slate-50 border-slate-200">
                        <p class="metric-label text-gray-700">{{ __('Customer Rating') }}</p>
                        <p class="metric-value text-amber-600">{{ number_format($totalSummaryData['overallRating'], 1) }}/5</p>
                        <p class="text-xs text-gray-500 mt-2">{{ __('Overall average') }}</p>
                    </div>
                    
                    <div class="summary-card bg-slate-50 border-slate-200">
                        <p class="metric-label text-gray-700">{{ __('Daily Average') }}</p>
                        <p class="metric-value text-orange-600">{{ number_format($totalSummaryData['dailyAverageRequests'], 1) }}</p>
                        <p class="text-xs text-gray-500 mt-2">{{ __('Requests per day') }}</p>
                    </div>
                    
                    <div class="summary-card bg-slate-50 border-slate-200">
                        <p class="metric-label text-gray-700">{{ __('Completion Rate') }}</p>
                        <p class="metric-value text-green-600">{{ number_format($totalSummaryData['completionRate'], 1) }}%</p>
                        <p class="text-xs text-gray-500 mt-2">{{ __('Jobs completed') }}</p>
                    </div>
                    
                    </div>
            </div>

            <!-- Filtered Period Summary Section -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">{{ __('Filtered Period Summary') }}</h3>
            </div>

            <div class="filter-section p-4 sm:p-6 print:hidden">
                <form method="GET" action="{{ route('reports.index') }}" id="reportFilter" class="space-y-6">
                    <!-- Quick Presets -->
                    <div class="hidden sm:block">
                        <p class="text-sm font-medium text-gray-700 mb-3">{{ __('Quick Date Ranges') }}</p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-2">
                            <button type="button" onclick="setDateRange('today')" class="preset-button inline-flex items-center justify-center border border-gray-300 px-3 py-2 text-sm text-gray-700">
                                {{ __('Today') }}
                            </button>
                            <button type="button" onclick="setDateRange('yesterday')" class="preset-button inline-flex items-center justify-center border border-gray-300 px-3 py-2 text-sm text-gray-700">
                                {{ __('Yesterday') }}
                            </button>
                            <button type="button" onclick="setDateRange('thisWeek')" class="preset-button inline-flex items-center justify-center border border-gray-300 px-3 py-2 text-sm text-gray-700">
                                {{ __('This Week') }}
                            </button>
                            <button type="button" onclick="setDateRange('lastWeek')" class="preset-button inline-flex items-center justify-center border border-gray-300 px-3 py-2 text-sm text-gray-700">
                                {{ __('Last Week') }}
                            </button>
                            <button type="button" onclick="setDateRange('thisMonth')" class="preset-button inline-flex items-center justify-center border border-gray-300 px-3 py-2 text-sm text-gray-700">
                                {{ __('This Month') }}
                            </button>
                            <button type="button" onclick="setDateRange('lastMonth')" class="preset-button inline-flex items-center justify-center border border-gray-300 px-3 py-2 text-sm text-gray-700">
                                {{ __('Last Month') }}
                            </button>
                            <button type="button" onclick="setDateRange('last30Days')" class="preset-button inline-flex items-center justify-center border border-gray-300 px-3 py-2 text-sm text-gray-700">
                                {{ __('Last 30 Days') }}
                            </button>
                            <button type="button" onclick="setDateRange('last90Days')" class="preset-button inline-flex items-center justify-center border border-gray-300 px-3 py-2 text-sm text-gray-700">
                                {{ __('Last 90 Days') }}
                            </button>
                            <button type="button" onclick="setDateRange('thisYear')" class="preset-button inline-flex items-center justify-center border border-gray-300 px-3 py-2 text-sm text-gray-700 font-semibold">
                                {{ __('This Year') }}
                            </button>
                            <button type="button" onclick="setDateRange('lastYear')" class="preset-button inline-flex items-center justify-center border border-gray-300 px-3 py-2 text-sm text-gray-700 font-semibold">
                                {{ __('Last Year') }}
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                        <div>
                            <x-input-label for="start_date" :value="__('Start Date')" class="text-sm font-medium text-gray-700" />
                            <x-text-input id="start_date" name="start_date" type="date" class="mt-1 block w-full date-input" :value="$startDate" />
                        </div>
                        <div>
                            <x-input-label for="end_date" :value="__('End Date')" class="text-sm font-medium text-gray-700" />
                            <x-text-input id="end_date" name="end_date" type="date" class="mt-1 block w-full date-input" :value="$endDate" />
                        </div>
                        <div class="flex gap-3">
                            <x-primary-button type="submit" class="px-6 py-2.5">{{ __('Apply') }}</x-primary-button>
                            <a href="{{ route('reports.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-6 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">{{ __('Reset') }}</a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="text-sm text-gray-600 mb-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        {{ __('Showing report from') }}
                        <span class="font-semibold">{{ $rangeStart->format('Y-m-d H:i') }}</span>
                        {{ __('to') }}
                        <span class="font-semibold">{{ $rangeEnd->format('Y-m-d H:i') }}</span>
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ __('Duration') }}: <span class="font-semibold">{{ $rangeStart->diffForHumans($rangeEnd, true) }}</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-8 fade-in">
                <div class="summary-card">
                    <p class="metric-label">{{ __('Requests Created') }}</p>
                    <p class="metric-value text-gray-900">{{ number_format($requestsCreated) }}</p>
                </div>

                <div class="summary-card">
                    <p class="metric-label">{{ __('Closed Jobs') }}</p>
                    <p class="metric-value text-teal-600">{{ number_format($closedJobs) }}</p>
                </div>

                <div class="summary-card" x-data="{ showRevenueAmount: false }">
                    <p class="metric-label">{{ __('Revenue') }}</p>
                    <div class="flex items-center justify-between min-h-[2.5rem]">
                        <p class="metric-value text-teal-600 flex-shrink-0" x-show="showRevenueAmount">{{ __('ETB') }} {{ number_format($paymentsReceivedAmount, 2) }}</p>
                        <p class="metric-value text-gray-400 flex-shrink-0" x-show="!showRevenueAmount">{{ __('ETB') }} ******</p>
                        <button
                            type="button"
                            class="inline-flex h-6 w-6 items-center justify-center rounded text-teal-600 hover:bg-teal-50 transition-colors flex-shrink-0"
                            @click="showRevenueAmount = !showRevenueAmount"
                            :title="showRevenueAmount ? '{{ __('Hide amount') }}' : '{{ __('Show amount') }}'"
                        >
                            <svg x-show="!showRevenueAmount" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg x-show="showRevenueAmount" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.77 21.77 0 0 1 5.06-5.94"></path>
                                <path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.8 21.8 0 0 1-3.17 4.86"></path>
                                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">{{ __(':count paid invoices', ['count' => number_format($paymentsReceivedCount)]) }}</p>
                </div>

                <div class="summary-card">
                    <p class="metric-label">{{ __('New Users') }}</p>
                    <p class="metric-value text-teal-600">{{ number_format($newUsers) }}</p>
                    <p class="text-xs text-gray-500 mt-2">{{ __('User growth') }}</p>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Revenue Trend Chart -->
                <div class="chart-card p-6 fade-in">
                    <h3 class="section-title">{{ __('Revenue Trend') }}</h3>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <!-- Service Request Status Distribution -->
                <div class="chart-card p-6 fade-in">
                    <h3 class="section-title">{{ __('Service Request Status') }}</h3>
                    <div class="chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Customer Ratings Distribution -->
                <div class="chart-card p-6 fade-in">
                    <h3 class="section-title">{{ __('Customer Ratings Distribution') }}</h3>
                    <div class="chart-container">
                        <canvas id="ratingsChart"></canvas>
                    </div>
                </div>

                <!-- User Registration Trend -->
                <div class="chart-card p-6 fade-in">
                    <h3 class="section-title">{{ __('User Registration Trend') }}</h3>
                    <div class="chart-container">
                        <canvas id="userRegistrationChart"></canvas>
                    </div>
                </div>

                <!-- Performance Metrics -->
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
                                <span class="text-sm font-medium text-gray-700">{{ __('Payment Collection Rate') }}</span>
                                <span class="font-bold text-gray-900">
                                    {{ $invoicesIssued > 0 ? round(($paymentsReceivedCount / $invoicesIssued) * 100, 1) : 0 }}%
                                </span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill blue" style="width: {{ $invoicesIssued > 0 ? min(($paymentsReceivedCount / $invoicesIssued) * 100, 100) : 0 }}%"></div>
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

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                
                    </div>
    </div>

    <script>
        // Set date range based on preset
        function setDateRange(preset) {
            const today = new Date();
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            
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
                case 'thisWeek':
                    startDate = new Date(today);
                    startDate.setDate(startDate.getDate() - today.getDay());
                    endDate = new Date(today);
                    break;
                case 'lastWeek':
                    startDate = new Date(today);
                    startDate.setDate(startDate.getDate() - today.getDay() - 7);
                    endDate = new Date(today);
                    endDate.setDate(endDate.getDate() - today.getDay() - 1);
                    break;
                case 'thisMonth':
                    startDate = new Date(today.getFullYear(), today.getMonth(), 1);
                    endDate = new Date(today);
                    break;
                case 'lastMonth':
                    startDate = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                    endDate = new Date(today.getFullYear(), today.getMonth(), 0);
                    break;
                case 'last30Days':
                    startDate = new Date(today);
                    startDate.setDate(startDate.getDate() - 30);
                    endDate = new Date(today);
                    break;
                case 'last90Days':
                    startDate = new Date(today);
                    startDate.setDate(startDate.getDate() - 90);
                    endDate = new Date(today);
                    break;
                case 'thisYear':
                    startDate = new Date(today.getFullYear(), 0, 1); // January 1st of current year
                    endDate = new Date(today);
                    break;
                case 'lastYear':
                    startDate = new Date(today.getFullYear() - 1, 0, 1); // January 1st of last year
                    endDate = new Date(today.getFullYear() - 1, 11, 31); // December 31st of last year
                    break;
            }
            
            startDateInput.value = startDate.toISOString().split('T')[0];
            endDateInput.value = endDate.toISOString().split('T')[0];
            
            // Auto-submit form
            document.getElementById('reportFilter').submit();
        }
        
        // Revenue Trend Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: @json($revenueChartData['labels']),
                datasets: [{
                    label: '{{ __('Revenue (:currency)', ['currency' => __('ETB')]) }}',
                    data: @json($revenueChartData['revenue']),
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: '{{ __('Transactions') }}',
                    data: @json($revenueChartData['count']),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: '{{ __('Revenue (:currency)', ['currency' => __('ETB')]) }}'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: '{{ __('Transactions') }}'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    },
                }
            }
        });

        // Service Request Status Distribution
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: @json($statusDistributionData['labels']),
                datasets: [{
                    data: @json($statusDistributionData['data']),
                    backgroundColor: @json($statusDistributionData['colors']),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // User Registration Trend Chart
        const userRegistrationCtx = document.getElementById('userRegistrationChart').getContext('2d');
        new Chart(userRegistrationCtx, {
            type: 'line',
            data: {
                labels: @json($userRegistrationData['labels']),
                datasets: [{
                    label: '{{ __('New Users') }}',
                    data: @json($userRegistrationData['data']),
                    borderColor: '#14b8a6',
                    backgroundColor: 'rgba(20, 184, 166, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        },
                        title: {
                            display: true,
                            text: '{{ __('Number of Users') }}'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        // Customer Ratings Distribution
        const ratingsCtx = document.getElementById('ratingsChart').getContext('2d');
        new Chart(ratingsCtx, {
            type: 'bar',
            data: {
                labels: @json($ratingsDistributionData['labels']),
                datasets: [{
                    label: '{{ __('Number of Ratings') }}',
                    data: @json($ratingsDistributionData['data']),
                    backgroundColor: [
                        '#ef4444',
                        '#f59e0b',
                        '#eab308',
                        '#84cc16',
                        '#10b981'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>
</x-app-layout>


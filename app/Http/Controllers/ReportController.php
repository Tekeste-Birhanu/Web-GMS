<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestFeedback;
use App\Models\ServiceRequestHistory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $startDate = (string) $request->query('start_date', now()->subDays(30)->toDateString());
        $endDate = (string) $request->query('end_date', now()->toDateString());
        
        try {
            $start = CarbonImmutable::parse($startDate)->startOfDay();
            $end = CarbonImmutable::parse($endDate)->endOfDay();
        } catch (\Throwable) {
            $start = now()->subDays(30)->startOfDay();
            $end = now()->endOfDay();
        }

        $requestsCreated = ServiceRequest::query()
            ->whereBetween('created_at', [$start, $end])
            ->count();

        // Closure rate on the reports page is shown as a percentage of requests created
        // within the selected window. To keep that metric meaningful (and <= 100%),
        // compute "closed among created-in-range" from the ServiceRequest table.
        $closedJobs = ServiceRequest::query()
            ->whereBetween('created_at', [$start, $end])
            ->where('status', 'closed')
            ->count();

        $invoicesIssued = Invoice::query()
            ->whereNotNull('issued_at')
            ->whereBetween('issued_at', [$start, $end])
            ->count();

        // Optimized: Combine payment queries into single query
        $paymentStats = Invoice::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('SUM(total_amount) as amount, COUNT(*) as count')
            ->first();
        
        $paymentsReceivedAmount = (float) $paymentStats->amount;
        $paymentsReceivedCount = $paymentStats->count;

        // Optimized: Combine feedback queries into single query
        $feedbackStats = ServiceRequestFeedback::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('COUNT(*) as count, AVG(rating) as avg_rating')
            ->first();
        
        $feedbackCount = $feedbackStats->count;
        $averageRating = (float) $feedbackStats->avg_rating;

        $newUsers = User::query()
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $closedRequests = ServiceRequest::query()
            ->with(['customer:id,name', 'mechanic:id,name'])
            ->where('status', 'closed')
            ->where(function ($query) use ($start, $end): void {
                $query->whereBetween('updated_at', [$start, $end])
                    ->orWhereBetween('closed_at', [$start, $end]);
            })
            ->orderByDesc('updated_at')
            ->limit(20)
            ->get();

        $paidInvoices = Invoice::query()
            ->with(['serviceRequest:id,customer_id,vehicle_plate', 'serviceRequest.customer:id,name', 'paymentReceiver:id,name'])
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->orderByDesc('paid_at')
            ->limit(20)
            ->get();

        $recentFeedback = ServiceRequestFeedback::query()
            ->with(['serviceRequest:id,vehicle_plate', 'customer:id,name'])
            ->whereBetween('created_at', [$start, $end])
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        // Prepare chart data
        $revenueChartData = $this->getRevenueChartData($start, $end);
        $statusDistributionData = $this->getServiceRequestStatusDistribution($start, $end);
        $ratingsDistributionData = $this->getRatingsDistribution($start, $end);
        $userRegistrationData = $this->getUserRegistrationData($start, $end);
        $totalSummaryData = $this->getTotalSummaryData();
        $monthlyComparisonData = $this->getMonthlyComparisonData($start, $end);

        return view('reports.index', [
            'startDate' => $start->toDateString(),
            'endDate' => $end->toDateString(),
            'rangeStart' => $start,
            'rangeEnd' => $end,
            'requestsCreated' => $requestsCreated,
            'closedJobs' => $closedJobs,
            'invoicesIssued' => $invoicesIssued,
            'paymentsReceivedAmount' => $paymentsReceivedAmount,
            'paymentsReceivedCount' => $paymentsReceivedCount,
            'feedbackCount' => $feedbackCount,
            'averageRating' => $averageRating,
            'newUsers' => $newUsers,
            'closedRequests' => $closedRequests,
            'paidInvoices' => $paidInvoices,
            'recentFeedback' => $recentFeedback,
            'revenueChartData' => $revenueChartData,
            'statusDistributionData' => $statusDistributionData,
            'ratingsDistributionData' => $ratingsDistributionData,
            'userRegistrationData' => $userRegistrationData,
            'totalSummaryData' => $totalSummaryData,
            'monthlyComparisonData' => $monthlyComparisonData,
        ]);
    }

    
    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function resolveWindow(CarbonImmutable $anchor, string $period): array
    {
        return match ($period) {
            'weekly' => [$anchor->startOfWeek(), $anchor->endOfWeek()],
            'monthly' => [$anchor->startOfMonth(), $anchor->endOfMonth()],
            'yearly' => [$anchor->startOfYear(), $anchor->endOfYear()],
            default => [$anchor->startOfDay(), $anchor->endOfDay()],
        };
    }

    /**
     * Get revenue chart data for the specified date range
     */
    private function getRevenueChartData(CarbonImmutable $start, CarbonImmutable $end): array
    {
        // Optimized: Limit to prevent performance issues with large date ranges
        $revenueData = Invoice::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('DATE(paid_at) as date, SUM(total_amount) as revenue, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->limit(100) // Maximum 100 data points
            ->get();

        return [
            'labels' => $revenueData->pluck('date')->map(fn($date) => CarbonImmutable::parse($date)->format('M j')),
            'revenue' => $revenueData->pluck('revenue')->map(fn($amount) => round((float) $amount, 2)),
            'count' => $revenueData->pluck('count'),
        ];
    }

    /**
     * Get service request status distribution
     */
    private function getServiceRequestStatusDistribution(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $statusData = ServiceRequest::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->orderByDesc('count')
            ->get();

        return [
            'labels' => $statusData->pluck('status')->map(fn($status) => ucfirst(str_replace('_', ' ', $status))),
            'data' => $statusData->pluck('count'),
            'colors' => ['#10b981', '#f59e0b', '#ef4444', '#6b7280', '#8b5cf6'],
        ];
    }

    /**
     * Get customer ratings distribution
     */
    private function getRatingsDistribution(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $ratingsData = ServiceRequestFeedback::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('rating, COUNT(*) as count')
            ->groupBy('rating')
            ->orderBy('rating')
            ->get();

        // Fill in missing ratings with 0
        $ratings = [];
        for ($i = 1; $i <= 5; $i++) {
            $rating = $ratingsData->firstWhere('rating', $i);
            $ratings[$i] = $rating ? $rating->count : 0;
        }

        return [
            'labels' => [
                __('1 Star'),
                __('2 Stars'),
                __('3 Stars'),
                __('4 Stars'),
                __('5 Stars')
            ],
            'data' => array_values($ratings),
        ];
    }

    /**
     * Get user registration chart data for the specified date range
     */
    private function getUserRegistrationData(CarbonImmutable $start, CarbonImmutable $end): array
    {
        // Optimized: Limit to prevent performance issues with large date ranges
        $userData = User::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->limit(100) // Maximum 100 data points
            ->get();

        return [
            'labels' => $userData->pluck('date')->map(fn($date) => CarbonImmutable::parse($date)->format('M j')),
            'data' => $userData->pluck('count'),
        ];
    }

    /**
     * Get total summary data (all-time metrics)
     */
    private function getTotalSummaryData(): array
    {
        // Total revenue (all-time)
        $totalRevenue = Invoice::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->sum('total_amount');

        // Total unique customers
        $totalCustomers = ServiceRequest::query()
            ->distinct('customer_id')
            ->whereNotNull('customer_id')
            ->count('customer_id');

        // Total requests (all-time)
        $totalRequests = ServiceRequest::query()->count();

        // Overall customer rating
        $overallRating = ServiceRequestFeedback::query()
            ->avg('rating');

        // Total users
        $totalUsers = User::query()->count();

        // Daily average requests
        $firstRequest = ServiceRequest::query()->orderBy('created_at')->first();
        $dailyAverageRequests = 0;
        if ($firstRequest) {
            $daysSinceFirst = $firstRequest->created_at->diffInDays(now()) ?: 1;
            $dailyAverageRequests = $totalRequests / $daysSinceFirst;
        }

        // Completion rate
        $totalClosedJobs = ServiceRequest::query()
            ->where('status', 'closed')
            ->count();
        $completionRate = $totalRequests > 0 ? ($totalClosedJobs / $totalRequests) * 100 : 0;

        return [
            'totalRevenue' => (float) $totalRevenue,
            'totalCustomers' => $totalCustomers,
            'totalRequests' => $totalRequests,
            'overallRating' => (float) $overallRating ?: 0,
            'totalUsers' => $totalUsers,
            'dailyAverageRequests' => round($dailyAverageRequests, 1),
            'completionRate' => round($completionRate, 1),
        ];
    }

    /**
     * Get monthly comparison data for key metrics
     */
    private function getMonthlyComparisonData(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $currentMonth = $start->format('Y-m');
        $previousMonth = $start->subMonth()->format('Y-m');
        
        $currentStart = $start->startOfMonth();
        $currentEnd = $start->endOfMonth();
        $previousStart = $start->subMonth()->startOfMonth();
        $previousEnd = $start->subMonth()->endOfMonth();

        // Current month metrics
        $currentRequests = ServiceRequest::whereBetween('created_at', [$currentStart, $currentEnd])->count();
        $currentRevenue = Invoice::where('status', 'paid')
            ->whereBetween('paid_at', [$currentStart, $currentEnd])
            ->sum('total_amount');
        $currentClosed = ServiceRequestHistory::where('to_status', 'closed')
            ->whereBetween('created_at', [$currentStart, $currentEnd])
            ->count();
        $currentUsers = User::whereBetween('created_at', [$currentStart, $currentEnd])->count();

        // Previous month metrics
        $previousRequests = ServiceRequest::whereBetween('created_at', [$previousStart, $previousEnd])->count();
        $previousRevenue = Invoice::where('status', 'paid')
            ->whereBetween('paid_at', [$previousStart, $previousEnd])
            ->sum('total_amount');
        $previousClosed = ServiceRequestHistory::where('to_status', 'closed')
            ->whereBetween('created_at', [$previousStart, $previousEnd])
            ->count();
        $previousUsers = User::whereBetween('created_at', [$previousStart, $previousEnd])->count();

        return [
            'requests' => [
                'current' => $currentRequests,
                'previous' => $previousRequests,
                'change' => $previousRequests > 0 ? round((($currentRequests - $previousRequests) / $previousRequests) * 100, 1) : 0,
            ],
            'revenue' => [
                'current' => (float) $currentRevenue,
                'previous' => (float) $previousRevenue,
                'change' => $previousRevenue > 0 ? round(((($currentRevenue - $previousRevenue) / $previousRevenue) * 100), 1) : 0,
            ],
            'closed' => [
                'current' => $currentClosed,
                'previous' => $previousClosed,
                'change' => $previousClosed > 0 ? round((($currentClosed - $previousClosed) / $previousClosed) * 100, 1) : 0,
            ],
            'users' => [
                'current' => $currentUsers,
                'previous' => $previousUsers,
                'change' => $previousUsers > 0 ? round((($currentUsers - $previousUsers) / $previousUsers) * 100, 1) : 0,
            ],
        ];
    }
}

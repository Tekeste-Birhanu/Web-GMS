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
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $closedJobs = ServiceRequestHistory::query()
            ->where('to_status', 'closed')
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $invoicesIssued = Invoice::query()
            ->whereNotNull('issued_at')
            ->whereBetween('issued_at', [$start, $end])
            ->count();

        $paymentsReceivedAmount = (float) Invoice::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->sum('total_amount');

        $paymentsReceivedCount = Invoice::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->count();

        $feedbackCount = ServiceRequestFeedback::query()
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $averageRating = (float) ServiceRequestFeedback::query()
            ->whereBetween('created_at', [$start, $end])
            ->avg('rating');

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
            'monthlyComparisonData' => $monthlyComparisonData,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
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

        $closedJobs = ServiceRequestHistory::query()
            ->where('to_status', 'closed')
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $invoicesIssued = Invoice::query()
            ->whereNotNull('issued_at')
            ->whereBetween('issued_at', [$start, $end])
            ->count();

        $paymentsReceivedAmount = (float) Invoice::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->sum('total_amount');

        $paymentsReceivedCount = Invoice::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->count();

        $feedbackCount = ServiceRequestFeedback::query()
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $averageRating = (float) ServiceRequestFeedback::query()
            ->whereBetween('created_at', [$start, $end])
            ->avg('rating');

        $closedRequests = ServiceRequest::query()
            ->with(['customer:id,name', 'mechanic:id,name'])
            ->where('status', 'closed')
            ->where(function ($query) use ($start, $end): void {
                $query->whereBetween('updated_at', [$start, $end])
                    ->orWhereBetween('closed_at', [$start, $end]);
            })
            ->orderByDesc('updated_at')
            ->limit(200)
            ->get();

        $paidInvoices = Invoice::query()
            ->with(['serviceRequest:id,customer_id,vehicle_plate', 'serviceRequest.customer:id,name', 'paymentReceiver:id,name'])
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->orderByDesc('paid_at')
            ->limit(200)
            ->get();

        $recentFeedback = ServiceRequestFeedback::query()
            ->with(['serviceRequest:id,vehicle_plate', 'customer:id,name'])
            ->whereBetween('created_at', [$start, $end])
            ->orderByDesc('created_at')
            ->limit(200)
            ->get();

        $filename = 'reports-'.$start->format('Ymd').'-to-'.$end->format('Ymd').'.csv';

        return response()->streamDownload(function () use (
            $start,
            $end,
            $requestsCreated,
            $closedJobs,
            $invoicesIssued,
            $paymentsReceivedAmount,
            $paymentsReceivedCount,
            $feedbackCount,
            $averageRating,
            $closedRequests,
            $paidInvoices,
            $recentFeedback,
        ): void {
            $handle = fopen('php://output', 'w');
            if (! $handle) {
                return;
            }

            fputcsv($handle, ['Report Range']);
            fputcsv($handle, ['Start Date', $start->format('Y-m-d H:i')]);
            fputcsv($handle, ['End Date', $end->format('Y-m-d H:i')]);
            fputcsv($handle, []);

            fputcsv($handle, ['Summary']);
            fputcsv($handle, ['Requests Created', $requestsCreated]);
            fputcsv($handle, ['Closed Jobs', $closedJobs]);
            fputcsv($handle, ['Invoices Issued', $invoicesIssued]);
            fputcsv($handle, ['Payments Received (Count)', $paymentsReceivedCount]);
            fputcsv($handle, ['Payments Received (ETB)', number_format($paymentsReceivedAmount, 2, '.', '')]);
            fputcsv($handle, ['Customer Feedback Count', $feedbackCount]);
            fputcsv($handle, ['Average Rating', $feedbackCount > 0 ? number_format($averageRating, 1, '.', '') : '0.0']);
            fputcsv($handle, []);

            fputcsv($handle, ['Closed Jobs']);
            fputcsv($handle, ['Request ID', 'Customer', 'Vehicle', 'Mechanic', 'Updated At']);
            foreach ($closedRequests as $requestItem) {
                fputcsv($handle, [
                    $requestItem->id,
                    $requestItem->customer?->name ?? '',
                    $requestItem->vehicle_plate ?? '',
                    $requestItem->mechanic?->name ?? '',
                    $requestItem->updated_at?->format('Y-m-d H:i') ?? '',
                ]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['Paid Invoices']);
            fputcsv($handle, ['Receipt', 'Request ID', 'Customer', 'Vehicle', 'Amount (ETB)', 'Paid At', 'Received By']);
            foreach ($paidInvoices as $invoice) {
                fputcsv($handle, [
                    $invoice->receipt_number ?? '',
                    $invoice->service_request_id,
                    $invoice->serviceRequest?->customer?->name ?? '',
                    $invoice->serviceRequest?->vehicle_plate ?? '',
                    number_format((float) $invoice->total_amount, 2, '.', ''),
                    $invoice->paid_at?->format('Y-m-d H:i') ?? '',
                    $invoice->paymentReceiver?->name ?? '',
                ]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['Recent Customer Feedback']);
            fputcsv($handle, ['Request ID', 'Customer', 'Vehicle', 'Rating', 'Comment', 'Submitted At']);
            foreach ($recentFeedback as $feedbackItem) {
                fputcsv($handle, [
                    $feedbackItem->service_request_id,
                    $feedbackItem->customer?->name ?? '',
                    $feedbackItem->serviceRequest?->vehicle_plate ?? '',
                    $feedbackItem->rating,
                    $feedbackItem->comment ?? '',
                    $feedbackItem->created_at?->format('Y-m-d H:i') ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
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
        $revenueData = Invoice::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('DATE(paid_at) as date, SUM(total_amount) as revenue, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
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
            'labels' => ['1 Star', '2 Stars', '3 Stars', '4 Stars', '5 Stars'],
            'data' => array_values($ratings),
        ];
    }

    /**
     * Get user registration chart data for the specified date range
     */
    private function getUserRegistrationData(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $userData = User::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'labels' => $userData->pluck('date')->map(fn($date) => CarbonImmutable::parse($date)->format('M j')),
            'data' => $userData->pluck('count'),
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

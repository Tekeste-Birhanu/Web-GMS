<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestFeedback;
use App\Models\ServiceRequestHistory;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $period = (string) $request->query('period', 'daily');
        if (! in_array($period, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
            $period = 'daily';
        }

        $dateInput = (string) $request->query('date', now()->toDateString());
        try {
            $anchor = CarbonImmutable::parse($dateInput);
        } catch (\Throwable) {
            $anchor = CarbonImmutable::now();
        }

        [$start, $end] = $this->resolveWindow($anchor, $period);

        $requestsCreated = ServiceRequest::query()
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $approvedJobs = ServiceRequestHistory::query()
            ->where('to_status', 'approved')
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

        $approvedOrClosedRequests = ServiceRequest::query()
            ->with(['customer:id,name', 'mechanic:id,name'])
            ->whereIn('status', ['approved', 'closed'])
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

        return view('reports.index', [
            'period' => $period,
            'anchorDate' => $anchor->toDateString(),
            'rangeStart' => $start,
            'rangeEnd' => $end,
            'requestsCreated' => $requestsCreated,
            'approvedJobs' => $approvedJobs,
            'closedJobs' => $closedJobs,
            'invoicesIssued' => $invoicesIssued,
            'paymentsReceivedAmount' => $paymentsReceivedAmount,
            'paymentsReceivedCount' => $paymentsReceivedCount,
            'feedbackCount' => $feedbackCount,
            'averageRating' => $averageRating,
            'approvedOrClosedRequests' => $approvedOrClosedRequests,
            'paidInvoices' => $paidInvoices,
            'recentFeedback' => $recentFeedback,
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
}

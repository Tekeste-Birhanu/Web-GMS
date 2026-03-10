<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestFeedback;
use App\Models\ServiceRequestHistory;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            'closedJobs' => $closedJobs,
            'invoicesIssued' => $invoicesIssued,
            'paymentsReceivedAmount' => $paymentsReceivedAmount,
            'paymentsReceivedCount' => $paymentsReceivedCount,
            'feedbackCount' => $feedbackCount,
            'averageRating' => $averageRating,
            'closedRequests' => $closedRequests,
            'paidInvoices' => $paidInvoices,
            'recentFeedback' => $recentFeedback,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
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

        $filename = 'reports-'.$period.'-'.$anchor->format('Ymd').'.csv';

        return response()->streamDownload(function () use (
            $period,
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

            fputcsv($handle, ['Report Period', ucfirst($period)]);
            fputcsv($handle, ['Range Start', $start->format('Y-m-d H:i')]);
            fputcsv($handle, ['Range End', $end->format('Y-m-d H:i')]);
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
}

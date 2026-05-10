<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AuditLogsExport;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AuditLogController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const HIDDEN_ACTION_PREFIXES = [
        'invoice.',
        'payment.',
    ];

    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);

        $logsQuery = $this->buildFilteredQuery($filters);

        $logs = $logsQuery->latest()->paginate(10)->withQueryString();

        $actions = $this->baseAuditLogQuery()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');
        $actionLabels = $this->actionLabels();
        $displayActionLabels = $this->buildDisplayActionLabels($actions, $actionLabels);

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'actions' => $actions,
            'actionLabels' => $displayActionLabels,
            'selectedAction' => $filters['action'],
            'dateFrom' => $filters['dateFrom'],
            'dateTo' => $filters['dateTo'],
            'search' => $filters['search'],
        ]);
    }

    public function exportCsv(Request $request): BinaryFileResponse
    {
        $filters = $this->extractFilters($request);
        $actionLabels = $this->actionLabels();

        $logs = $this->buildFilteredQuery($filters)
            ->latest()
            ->limit(10000)
            ->get();

        $filename = 'audit-logs-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new AuditLogsExport($logs, $actionLabels), $filename);
    }

    /**
     * @return array<string, string>
     */
    private function actionLabels(): array
    {
        return [
            'auth.login_success' => 'Login Successful',
            'auth.login_failed' => 'Login Failed',
            'auth.logout' => 'Logged Out',
            'auth.verification_otp_failed' => 'Verification OTP Delivery Failed',
            'security.new_device_alert_sent' => 'New Device Alert Sent',
            'security.new_device_alert_failed' => 'New Device Alert Failed',
            'security.new_device_not_me_clicked' => 'New Device Not-Me Clicked',
            'security.new_device_not_me_invalid_link' => 'New Device Invalid Link Used',
            'security.password_reset_link_issued_from_alert' => 'Alert Password Reset Link Issued',
            'security.sessions_revoked_after_reset' => 'Sessions Revoked After Reset',
            'security.password_reset_completed' => 'Password Reset Completed',
            'user.created' => 'User Created',
            'user.updated' => 'User Updated',
            'user.status_toggled' => 'User Status Changed',
            'profile.updated' => 'Profile Updated',
            'profile.deleted' => 'Profile Deleted',
            'service_request.created' => 'Service Request Created',
            'service_request.assigned' => 'Service Request Assigned',
            'service_request.status_updated' => 'Service Request Status Updated',
            'service_request.cancelled' => 'Service Request Cancelled',
            'service_request.part_requested' => 'Part Requested For Service',
            'service_request.feedback_submitted' => 'Service Feedback Submitted',
            'service_request.review_needed' => 'Service Request Needs Review',
            'service_request.feedback_received' => 'Service Feedback Received',
            'service_request.feedback_updated' => 'Service Feedback Updated',
            'service_request.changes_required' => 'Service Request Changes Required',
            'service_request.awaiting_dropoff' => 'Awaiting Vehicle Drop-off',
            'service_request.vehicle_received' => 'Vehicle Received',
            'service_request.approved' => 'Service Request Approved',
            'service_request.closed' => 'Service Request Closed',
            'service_request.assigned.team' => 'Service Team Assigned',
            'service_request.assigned.forwarded' => 'Service Assignment Forwarded',
            'service_request.assigned.customer' => 'Customer Notified Of Assignment',
            'service_request.status_updated.staff' => 'Staff Notified Of Status Change',
            'service_request.notification_failed' => 'Service Notification Delivery Failed',
            'part.created' => 'Part Created',
            'part.updated' => 'Part Updated',
            'part.status_toggled' => 'Part Status Changed',
            'part_request.issued' => 'Part Request Issued',
            'part_request.denied' => 'Part Request Denied',
            'part_request.received' => 'Part Request Received',
            'invoice.issued' => 'Invoice Issued',
            'invoice.paid' => 'Invoice Paid',
            'invoice.paid.gateway' => 'Payment',
            'invoice.paid.gateway.reception' => 'Payment Notification Sent To Reception',
            'invoice.customer_payment.pending' => 'Payment Pending Review',
            'invoice.customer_payment.submitted' => 'Payment Submitted',
            'invoice.customer_payment.approved' => 'Payment Approved',
            'invoice.customer_payment.rejected' => 'Payment Rejected',
            'invoice.payment.failed' => 'Payment Failed',
        ];
    }

    private function buildDisplayActionLabels($actions, array $baseLabels): array
    {
        $labels = $baseLabels;

        foreach ($actions as $action) {
            $actionKey = (string) $action;

            if (! isset($labels[$actionKey])) {
                $labels[$actionKey] = $this->humanizeActionKey($actionKey);
            }
        }

        return $labels;
    }

    private function humanizeActionKey(string $actionKey): string
    {
        $normalized = str_replace(['.', '_', '-'], ' ', $actionKey);
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;

        return ucwords(trim($normalized));
    }

    /**
     * @return array{
     *     action:string,
     *     dateFrom:string,
     *     dateTo:string,
     *     search:string,
     *     fromBoundary:?Carbon,
     *     toBoundary:?Carbon
     * }
     */
    private function extractFilters(Request $request): array
    {
        $action = trim((string) $request->query('action', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $search = trim((string) $request->query('q', ''));

        $fromBoundary = null;
        if ($dateFrom !== '') {
            try {
                $fromBoundary = Carbon::parse($dateFrom)->startOfDay();
            } catch (\Throwable) {
                $dateFrom = '';
            }
        }

        $toBoundary = null;
        if ($dateTo !== '') {
            try {
                $toBoundary = Carbon::parse($dateTo)->endOfDay();
            } catch (\Throwable) {
                $dateTo = '';
            }
        }

        return [
            'action' => $action,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'search' => $search,
            'fromBoundary' => $fromBoundary,
            'toBoundary' => $toBoundary,
        ];
    }

    /**
     * @param  array{
     *     action:string,
     *     dateFrom:string,
     *     dateTo:string,
     *     search:string,
     *     fromBoundary:?Carbon,
     *     toBoundary:?Carbon
     * }  $filters
     */
    private function buildFilteredQuery(array $filters): Builder
    {
        $actionLabels = $this->actionLabels();

        return $this->baseAuditLogQuery()
            ->with('actor:id,name,email')
            ->when($filters['action'] !== '', fn ($query) => $query->where('action', $filters['action']))
            ->when($filters['search'] !== '', function ($query) use ($filters, $actionLabels) {
                $search = $filters['search'];
                $terms = preg_split('/\s+/', $search) ?: [];
                $terms = array_values(array_filter(array_map('trim', $terms), static fn (string $term): bool => $term !== ''));

                if (empty($terms)) {
                    return;
                }

                $matchedActionKeys = collect($actionLabels)
                    ->filter(static fn (string $label, string $key): bool => str_contains(strtolower($label), strtolower($search)) || str_contains(strtolower($key), strtolower($search)))
                    ->keys()
                    ->values()
                    ->all();

                foreach ($terms as $term) {
                    $query->where(function ($termQuery) use ($term, $matchedActionKeys) {
                        $termQuery
                            ->where('ip_address', 'like', '%'.$term.'%')
                            ->orWhere('request_path', 'like', '%'.$term.'%')
                            ->orWhere('request_method', 'like', '%'.$term.'%')
                            ->orWhere('action', 'like', '%'.$term.'%')
                            ->orWhereHas('actor', function ($actorQuery) use ($term) {
                                $actorQuery
                                    ->where('name', 'like', '%'.$term.'%')
                                    ->orWhere('email', 'like', '%'.$term.'%');
                            });

                        if (! empty($matchedActionKeys)) {
                            $termQuery->orWhereIn('action', $matchedActionKeys);
                        }
                    });
                }
            })
            ->when($filters['fromBoundary'] !== null, fn ($query) => $query->where('created_at', '>=', $filters['fromBoundary']))
            ->when($filters['toBoundary'] !== null, fn ($query) => $query->where('created_at', '<=', $filters['toBoundary']));
    }

    private function baseAuditLogQuery(): Builder
    {
        return AuditLog::query()
            ->where(function (Builder $query): void {
                foreach (self::HIDDEN_ACTION_PREFIXES as $prefix) {
                    $query->where('action', 'not like', $prefix.'%');
                }
            });
    }
}



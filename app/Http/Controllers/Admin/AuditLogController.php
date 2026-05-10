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
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);

        $logsQuery = $this->buildFilteredQuery($filters);

        $logs = $logsQuery->latest()->paginate(10)->withQueryString();

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');
        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'actions' => $actions,
            'actionLabels' => $this->actionLabels(),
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
            'service_request.created' => 'Request Created',
            'service_request.assigned' => 'Request Assigned',
            'service_request.status_updated' => 'Request Status Updated',
            'service_request.cancelled' => 'Request Cancelled',
            'service_request.part_requested' => 'Part Requested',
            'service_request.feedback_submitted' => 'Feedback Submitted',
            'part.created' => 'Part Created',
            'part.updated' => 'Part Updated',
            'part.status_toggled' => 'Part Status Changed',
            'part_request.issued' => 'Part Request Issued',
            'part_request.denied' => 'Part Request Denied',
            'invoice.issued' => 'Invoice Issued',
            'invoice.paid' => 'Invoice Paid',
        ];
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

        return AuditLog::query()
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
}



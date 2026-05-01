<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);

        $logsQuery = $this->buildFilteredQuery($filters);

        $logs = $logsQuery->latest()->simplePaginate(10)->withQueryString();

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
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $actionLabels = $this->actionLabels();

        $logs = $this->buildFilteredQuery($filters)
            ->latest()
            ->limit(10000)
            ->get();

        $filename = 'audit-logs-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($logs, $actionLabels): void {
            $handle = fopen('php://output', 'w');

            if (! $handle) {
                return;
            }

            fputcsv($handle, [
                'Time',
                'Actor Name',
                'Actor Email',
                'Action',
                'Action Label',
                'Resource Type',
                'Resource ID',
                'Request Method',
                'Request Path',
                'IP Address',
                'Metadata',
            ]);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->created_at?->format('Y-m-d H:i:s'),
                    $log->actor?->name ?? 'System',
                    $log->actor?->email ?? '',
                    $log->action,
                    $actionLabels[$log->action] ?? $log->action,
                    class_basename((string) $log->auditable_type),
                    $log->auditable_id,
                    $log->request_method,
                    $log->request_path,
                    $log->ip_address,
                    ! empty($log->metadata) ? json_encode($log->metadata, JSON_UNESCAPED_UNICODE) : '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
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
     * @return array{action:string,dateFrom:string,dateTo:string,fromBoundary:?Carbon,toBoundary:?Carbon}
     */
    private function extractFilters(Request $request): array
    {
        $action = trim((string) $request->query('action', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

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
            'fromBoundary' => $fromBoundary,
            'toBoundary' => $toBoundary,
        ];
    }

    /**
     * @param  array{action:string,dateFrom:string,dateTo:string,fromBoundary:?Carbon,toBoundary:?Carbon}  $filters
     */
    private function buildFilteredQuery(array $filters): Builder
    {
        return AuditLog::query()
            ->with('actor:id,name,email')
            ->when($filters['action'] !== '', fn ($query) => $query->where('action', $filters['action']))
            ->when($filters['fromBoundary'] !== null, fn ($query) => $query->where('created_at', '>=', $filters['fromBoundary']))
            ->when($filters['toBoundary'] !== null, fn ($query) => $query->where('created_at', '<=', $filters['toBoundary']));
    }
}



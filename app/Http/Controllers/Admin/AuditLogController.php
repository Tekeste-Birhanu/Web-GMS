<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $action = trim((string) $request->query('action', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $isPrint = $request->boolean('print');

        $fromBoundary = $dateFrom !== '' ? Carbon::parse($dateFrom)->startOfDay() : null;
        $toBoundary = $dateTo !== '' ? Carbon::parse($dateTo)->endOfDay() : null;

        $logsQuery = AuditLog::query()
            ->with('actor:id,name,email')
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->when($fromBoundary !== null, fn ($query) => $query->where('created_at', '>=', $fromBoundary))
            ->when($toBoundary !== null, fn ($query) => $query->where('created_at', '<=', $toBoundary))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('action', 'like', '%'.$search.'%')
                        ->orWhere('request_path', 'like', '%'.$search.'%')
                        ->orWhere('ip_address', 'like', '%'.$search.'%')
                        ->orWhereHas('actor', function ($actorQuery) use ($search): void {
                            $actorQuery->where('name', 'like', '%'.$search.'%')
                                ->orWhere('email', 'like', '%'.$search.'%');
                        });
                });
            });

        $logs = $isPrint
            ? $logsQuery->latest()->limit(5000)->get()
            : $logsQuery->latest()->paginate(20)->withQueryString();

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'actions' => $actions,
            'search' => $search,
            'selectedAction' => $action,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'isPrint' => $isPrint,
        ]);
    }
}

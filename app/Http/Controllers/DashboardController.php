<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Part;
use App\Models\PartRequest;
use App\Models\ServiceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->role === 'customer') {
            return redirect()->route('service-requests.index');
        }

        if ($user->role === 'inventory_manager') {
            return redirect()->route('inventory.index');
        }

        $start = Carbon::today();
        $end = Carbon::today()->endOfDay();

        $kpis = [
            'requests_today' => ServiceRequest::query()->whereBetween('created_at', [$start, $end])->count(),
            'in_progress' => ServiceRequest::query()->where('status', 'in_progress')->count(),
            'pending_approval' => ServiceRequest::query()->where('status', 'pending_approval')->count(),
            'closed_today' => ServiceRequest::query()->where('status', 'closed')->whereBetween('closed_at', [$start, $end])->count(),
            'invoices_issued_today' => Invoice::query()->whereNotNull('issued_at')->whereBetween('issued_at', [$start, $end])->count(),
            'payments_received_today_count' => Invoice::query()->where('status', 'paid')->whereNotNull('paid_at')->whereBetween('paid_at', [$start, $end])->count(),
            'payments_received_today_amount' => (float) Invoice::query()->where('status', 'paid')->whereNotNull('paid_at')->whereBetween('paid_at', [$start, $end])->sum('total_amount'),
            'low_stock_parts' => Part::query()->where('is_active', true)->whereColumn('quantity_on_hand', '<=', 'reorder_level')->count(),
            'pending_part_requests' => PartRequest::query()->where('status', 'pending')->count(),
        ];

        $pendingApprovals = ServiceRequest::query()
            ->with(['customer:id,name', 'mechanic:id,name'])
            ->where('status', 'pending_approval')
            ->latest('updated_at')
            ->limit(8)
            ->get();

        $pendingPartRequests = PartRequest::query()
            ->with([
                'serviceRequest:id,vehicle_plate,vehicle_model',
                'part:id,name,sku,unit',
                'requester:id,name',
            ])
            ->where('status', 'pending')
            ->latest('requested_at')
            ->limit(8)
            ->get();

        return view('dashboard', [
            'kpis' => $kpis,
            'pendingApprovals' => $pendingApprovals,
            'pendingPartRequests' => $pendingPartRequests,
        ]);
    }
}

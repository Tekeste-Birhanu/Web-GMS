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
        $isMechanic = $user->role === 'mechanic';

        if ($isMechanic) {
            $kpis = [
                'requests_today' => ServiceRequest::query()
                    ->whereHas('assignedMechanics', fn ($query) => $query->where('users.id', $user->id))
                    ->whereBetween('assigned_at', [$start, $end])
                    ->count(),
                'in_progress' => ServiceRequest::query()
                    ->whereHas('assignedMechanics', fn ($query) => $query->where('users.id', $user->id))
                    ->where('status', 'in_progress')
                    ->count(),
                'pending_approval' => ServiceRequest::query()
                    ->whereHas('assignedMechanics', fn ($query) => $query->where('users.id', $user->id))
                    ->where('status', 'pending_approval')
                    ->count(),
                'closed_today' => ServiceRequest::query()
                    ->whereHas('assignedMechanics', fn ($query) => $query->where('users.id', $user->id))
                    ->where('status', 'closed')
                    ->whereBetween('closed_at', [$start, $end])
                    ->count(),
                'invoices_issued_today' => 0,
                'payments_received_today_count' => 0,
                'payments_received_today_amount' => 0.0,
                'low_stock_parts' => 0,
                'pending_part_requests' => 0,
            ];

            $myRequests = ServiceRequest::query()
                ->with(['customer:id,name', 'vehicle:id,plate_number,make,model,year'])
                ->whereHas('assignedMechanics', fn ($query) => $query->where('users.id', $user->id))
                ->whereIn('status', ['assigned', 'in_progress', 'changes_required', 'pending_approval'])
                ->latest('updated_at')
                ->limit(8)
                ->get();

            return view('dashboard', [
                'kpis' => $kpis,
                'pendingApprovals' => collect(),
                'pendingPartRequests' => collect(),
                'myRequests' => $myRequests,
                'isMechanicDashboard' => true,
            ]);
        }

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
            'myRequests' => collect(),
            'isMechanicDashboard' => false,
        ]);
    }
}

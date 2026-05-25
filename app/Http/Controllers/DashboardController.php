<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Part;
use App\Models\PartRequest;
use App\Models\PartStockMovement;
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
            $activeStatuses = [
                'pending',
                'awaiting_dropoff',
                'vehicle_received',
                'assigned',
                'in_progress',
                'pending_approval',
                'changes_required',
                'approved',
            ];

            $activeRequests = ServiceRequest::query()
                ->with([
                    'histories' => fn ($query) => $query
                        ->select(['id', 'service_request_id', 'note', 'created_at'])
                        ->latest('created_at'),
                ])
                ->where('customer_id', $user->id)
                ->whereIn('status', $activeStatuses)
                ->latest('updated_at')
                ->limit(10)
                ->get();

            return view('dashboard', [
                'kpis' => [],
                'pendingApprovals' => collect(),
                'pendingPartRequests' => collect(),
                'awaitingReceiptPartRequests' => collect(),
                'myRequests' => collect(),
                'activeRequests' => $activeRequests,
                'isCustomerDashboard' => true,
                'isMechanicDashboard' => false,
                'isInventoryDashboard' => false,
            ]);
        }

        $start = Carbon::today();
        $end = Carbon::today()->endOfDay();
        $isMechanic = $user->role === 'mechanic';
        $isChiefMechanic = $user->role === 'chief_mechanic';
        $isInventoryManager = $user->role === 'inventory_manager';

        if ($isInventoryManager) {
            $kpis = [
                'active_parts' => Part::query()->where('is_active', true)->count(),
                'low_stock_parts' => Part::query()->where('is_active', true)->whereColumn('quantity_on_hand', '<=', 'reorder_level')->count(),
                'out_of_stock_parts' => Part::query()->where('is_active', true)->where('quantity_on_hand', 0)->count(),
                'pending_part_requests' => PartRequest::query()->where('status', 'pending')->count(),
                'issued_awaiting_receipt' => PartRequest::query()->where('status', 'issued')->count(),
                'parts_added_today' => Part::query()->whereBetween('created_at', [$start, $end])->count(),
                'stock_movements_today' => PartStockMovement::query()->whereBetween('created_at', [$start, $end])->count(),
            ];

            $pendingPartRequests = PartRequest::query()
                ->with([
                    'serviceRequest:id,customer_id,vehicle_plate,vehicle_model',
                    'serviceRequest.customer:id,name',
                    'part:id,name,sku,unit',
                    'requester:id,name',
                ])
                ->where('status', 'pending')
                ->latest('requested_at')
                ->limit(8)
                ->get();

            $awaitingReceiptPartRequests = PartRequest::query()
                ->with([
                    'serviceRequest:id,customer_id,vehicle_plate,vehicle_model',
                    'serviceRequest.customer:id,name',
                    'part:id,name,sku,unit',
                    'requester:id,name',
                    'handler:id,name',
                ])
                ->where('status', 'issued')
                ->latest('handled_at')
                ->limit(8)
                ->get();

            return view('dashboard', [
                'kpis' => $kpis,
                'pendingApprovals' => collect(),
                'pendingPartRequests' => $pendingPartRequests,
                'awaitingReceiptPartRequests' => $awaitingReceiptPartRequests,
                'myRequests' => collect(),
                'activeRequests' => collect(),
                'isCustomerDashboard' => false,
                'isMechanicDashboard' => false,
                'isChiefDashboard' => false,
                'isInventoryDashboard' => true,
            ]);
        }

        if ($isChiefMechanic) {
            $kpis = [
                'requests_today'   => ServiceRequest::query()->whereBetween('created_at', [$start, $end])->count(),
                'in_progress'      => ServiceRequest::query()->where('status', 'in_progress')->count(),
                'pending_approval' => ServiceRequest::query()->where('status', 'pending_approval')->count(),
                'closed_today'     => ServiceRequest::query()->where('status', 'closed')->whereBetween('closed_at', [$start, $end])->count(),
                'low_stock_parts'        => Part::query()->where('is_active', true)->whereColumn('quantity_on_hand', '<=', 'reorder_level')->count(),
                'unassigned_requests'    => ServiceRequest::query()->where('status', 'vehicle_received')->doesntHave('assignedMechanics')->count(),
            ];

            $pendingApprovals = ServiceRequest::query()
                ->with(['customer:id,name', 'mechanic:id,name'])
                ->where('status', 'pending_approval')
                ->latest('updated_at')
                ->limit(8)
                ->get();

            $myRequests = ServiceRequest::query()
                ->with(['customer:id,name', 'vehicle:id,plate_number,make,model,year'])
                ->whereHas('assignedMechanics', fn ($query) => $query->where('users.id', $user->id))
                ->whereIn('status', ['assigned', 'in_progress', 'changes_required', 'pending_approval'])
                ->latest('updated_at')
                ->limit(8)
                ->get();

            return view('dashboard', [
                'kpis'                        => $kpis,
                'pendingApprovals'            => $pendingApprovals,
                'pendingPartRequests'         => collect(),
                'awaitingReceiptPartRequests' => collect(),
                'myRequests'                  => $myRequests,
                'activeRequests'              => collect(),
                'isCustomerDashboard'         => false,
                'isMechanicDashboard'         => false,
                'isChiefDashboard'            => true,
                'isInventoryDashboard'        => false,
            ]);
        }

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
                'awaitingReceiptPartRequests' => collect(),
                'myRequests' => $myRequests,
                'activeRequests' => collect(),
                'isCustomerDashboard' => false,
                'isMechanicDashboard' => true,
                'isChiefDashboard' => false,
                'isInventoryDashboard' => false,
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
            'unassigned_requests' => ServiceRequest::query()->whereIn('status', ['vehicle_received'])->doesntHave('assignedMechanics')->count(),
        ];

        $pendingApprovals = ServiceRequest::query()
            ->with(['customer:id,name', 'mechanic:id,name'])
            ->where('status', 'pending_approval')
            ->latest('updated_at')
            ->limit(8)
            ->get();

        return view('dashboard', [
            'kpis' => $kpis,
            'pendingApprovals' => $pendingApprovals,
            'pendingPartRequests' => collect(),
            'awaitingReceiptPartRequests' => collect(),
            'myRequests' => collect(),
            'activeRequests' => collect(),
            'isCustomerDashboard' => false,
            'isMechanicDashboard' => false,
            'isChiefDashboard' => false,
            'isInventoryDashboard' => false,
        ]);
    }
}

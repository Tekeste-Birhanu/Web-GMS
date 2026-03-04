<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $requests = ServiceRequest::query()
            ->with(['customer:id,name,phone', 'mechanic:id,name', 'parts:id,name'])
            ->where('status', 'pending_approval')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('id', $search)
                        ->orWhere('vehicle_plate', 'like', '%'.$search.'%')
                        ->orWhere('vehicle_model', 'like', '%'.$search.'%')
                        ->orWhereHas('customer', function ($customerQuery) use ($search) {
                            $customerQuery->where('name', 'like', '%'.$search.'%')
                                ->orWhere('phone', 'like', '%'.$search.'%');
                        });
                });
            })
            ->orderBy('completed_at')
            ->orderBy('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('approvals.index', [
            'requests' => $requests,
            'search' => $search,
        ]);
    }
}

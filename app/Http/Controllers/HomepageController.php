<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequestFeedback;
use App\Support\HomepageContent;
use Illuminate\View\View;

class HomepageController extends Controller
{
    public function __invoke(): View
    {
        $testimonials = ServiceRequestFeedback::query()
            ->approvedForHomepage()
            ->with(['customer:id,name', 'serviceRequest:id,vehicle_plate'])
            ->orderByDesc('homepage_approved_at')
            ->limit(6)
            ->get();

        return view('welcome', [
            'content' => HomepageContent::get(),
            'testimonials' => $testimonials,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequestFeedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestimonialModerationController extends Controller
{
    public function index(): View
    {
        $feedbackItems = ServiceRequestFeedback::query()
            ->with(['customer:id,name', 'serviceRequest:id,vehicle_plate'])
            ->whereNotNull('comment')
            ->orderByDesc('submitted_at')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.testimonials.index', [
            'feedbackItems' => $feedbackItems,
        ]);
    }

    public function approve(Request $request, ServiceRequestFeedback $feedback): RedirectResponse
    {
        if (blank($feedback->comment)) {
            return back()->withErrors([
                'testimonial' => 'Only feedback with comment text can be approved for homepage testimonials.',
            ]);
        }

        $feedback->update([
            'is_homepage_approved' => true,
            'homepage_approved_at' => now(),
            'homepage_approved_by' => $request->user()->id,
        ]);

        return back()->with('status', 'testimonial-approved');
    }

    public function unapprove(ServiceRequestFeedback $feedback): RedirectResponse
    {
        $feedback->update([
            'is_homepage_approved' => false,
            'homepage_approved_at' => null,
            'homepage_approved_by' => null,
        ]);

        return back()->with('status', 'testimonial-removed');
    }
}


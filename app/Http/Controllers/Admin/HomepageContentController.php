<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\HomepageContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomepageContentController extends Controller
{
    public function edit(): View
    {
        return view('admin.website.homepage-edit', [
            'content' => HomepageContent::get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $cardsPayload = $request->input('cards', []);
        if (is_string($cardsPayload)) {
            $decoded = json_decode($cardsPayload, true);
            $cardsPayload = is_array($decoded) ? $decoded : [];
        }
        $request->merge(['cards' => $cardsPayload]);

        $validated = $request->validate([
            'brand_name' => ['required', 'string', 'max:120'],
            'page_title' => ['required', 'string', 'max:180'],
            'location_badge' => ['required', 'string', 'max:120'],
            'hero_title' => ['required', 'string', 'max:255'],
            'hero_lead' => ['required', 'string', 'max:1200'],
            'metric_1_value' => ['required', 'string', 'max:40'],
            'metric_1_label' => ['required', 'string', 'max:80'],
            'metric_2_value' => ['required', 'string', 'max:40'],
            'metric_2_label' => ['required', 'string', 'max:80'],
            'metric_3_value' => ['required', 'string', 'max:40'],
            'metric_3_label' => ['required', 'string', 'max:80'],
            'panel_title' => ['required', 'string', 'max:160'],
            'panel_body' => ['required', 'string', 'max:1000'],
            'panel_item_1' => ['required', 'string', 'max:160'],
            'panel_item_2' => ['required', 'string', 'max:160'],
            'panel_item_3' => ['required', 'string', 'max:160'],
            'panel_item_4' => ['required', 'string', 'max:160'],
            'section_title' => ['required', 'string', 'max:180'],
            'section_sub' => ['required', 'string', 'max:800'],
            'cards' => ['required', 'array', 'min:1', 'max:12'],
            'cards.*.title' => ['required', 'string', 'max:120'],
            'cards.*.body' => ['required', 'string', 'max:600'],
            'final_title' => ['required', 'string', 'max:180'],
            'final_sub' => ['required', 'string', 'max:600'],
            'footer_left' => ['required', 'string', 'max:180'],
            'footer_right' => ['required', 'string', 'max:180'],
        ]);

        HomepageContent::put($validated);

        return redirect()
            ->route('admin.website.homepage.edit')
            ->with('status', 'homepage-content-updated');
    }
}

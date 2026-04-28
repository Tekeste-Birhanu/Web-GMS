<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequestFeedback;
use App\Support\WebsiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HomepageContentController extends Controller
{
    public function edit(): View
    {
        $testimonials = ServiceRequestFeedback::query()
            ->approvedForHomepage()
            ->with(['customer:id,name', 'serviceRequest:id,vehicle_plate'])
            ->orderByDesc('homepage_approved_at')
            ->limit(6)
            ->get();

        return view('admin.website.homepage-edit', [
            'content' => WebsiteContent::get(),
            'testimonials' => $testimonials,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $services = $request->input('services', []);
        if (is_array($services) && isset($services['cards']) && is_array($services['cards'])) {
            $normalizedCards = [];
            foreach ($services['cards'] as $card) {
                if (! is_array($card)) {
                    continue;
                }
                $icon = trim((string) ($card['icon'] ?? ''));
                $title = trim((string) ($card['title'] ?? ''));
                $bullets = $card['bullets'] ?? '';
                if (is_string($bullets)) {
                    $lines = preg_split('/\r\n|\r|\n/', $bullets) ?: [];
                    $bullets = array_values(array_filter(array_map(
                        static fn (mixed $line): string => trim((string) $line),
                        $lines
                    )));
                } elseif (! is_array($bullets)) {
                    $bullets = [];
                } else {
                    $bullets = array_values(array_filter(array_map(static fn ($l) => trim((string) $l), $bullets)));
                }
                if ($icon === '' && $title === '' && $bullets === []) {
                    continue;
                }
                $normalizedCards[] = [
                    'icon' => $icon,
                    'title' => $title,
                    'bullets' => $bullets,
                ];
            }
            $services['cards'] = $normalizedCards;
            $request->merge(['services' => $services]);
        }

        $contact = $request->input('contact', []);
        if (is_array($contact) && isset($contact['cards']) && is_array($contact['cards'])) {
            $normalizedContactCards = [];
            foreach ($contact['cards'] as $card) {
                if (! is_array($card)) {
                    continue;
                }
                $icon = trim((string) ($card['icon'] ?? ''));
                $title = trim((string) ($card['title'] ?? ''));
                $body = trim((string) ($card['body'] ?? ''));
                $href = trim((string) ($card['href'] ?? ''));
                if ($icon === '' && $title === '' && $body === '') {
                    continue;
                }
                $normalizedContactCards[] = [
                    'icon' => $icon,
                    'title' => $title,
                    'body' => $body,
                    'href' => $href,
                ];
            }
            $contact['cards'] = $normalizedContactCards;
            $request->merge(['contact' => $contact]);
        }

        $allowedServiceIcons = array_keys(config('marketing_icons.service_icons', []));
        $allowedContactIcons = array_keys(config('marketing_icons.contact_icons', []));
        if ($allowedServiceIcons === []) {
            $allowedServiceIcons = ['build'];
        }
        if ($allowedContactIcons === []) {
            $allowedContactIcons = ['mail'];
        }

        $validated = $request->validate([
            'page_title' => ['required', 'string', 'max:180'],
            'brand_name' => ['required', 'string', 'max:120'],
            'brand_short' => ['nullable', 'string', 'max:40'],
            'hero.title' => ['required', 'string', 'max:400'],
            'hero.lead' => ['required', 'string', 'max:2500'],
            'hero.image_url' => ['required', 'string', 'max:2500'],
            'services.cards' => ['required', 'array', 'min:1', 'max:20'],
            'services.cards.*.icon' => ['required', 'string', Rule::in($allowedServiceIcons)],
            'services.cards.*.title' => ['required', 'string', 'max:200'],
            'services.cards.*.bullets' => ['nullable', 'array', 'max:30'],
            'services.cards.*.bullets.*' => ['string', 'max:500'],
            'about.heading' => ['required', 'string', 'max:400'],
            'about.body' => ['required', 'string', 'max:4000'],
            'about.image' => ['required', 'string', 'max:500'],
            'contact.heading' => ['required', 'string', 'max:400'],
            'contact.intro' => ['required', 'string', 'max:2000'],
            'contact.cards' => ['required', 'array', 'min:1', 'max:12'],
            'contact.cards.*.icon' => ['required', 'string', Rule::in($allowedContactIcons)],
            'contact.cards.*.title' => ['required', 'string', 'max:120'],
            'contact.cards.*.body' => ['required', 'string', 'max:2000'],
            'contact.cards.*.href' => ['nullable', 'string', 'max:500'],
            'cta.title' => ['required', 'string', 'max:400'],
            'cta.body' => ['required', 'string', 'max:2000'],
            'footer.brand' => ['required', 'string', 'max:200'],
            'footer.location' => ['required', 'string', 'max:200'],
            'footer.copyright_year' => ['required', 'string', 'max:20'],
            'footer.rights' => ['required', 'string', 'max:200'],
            'footer.developed_by' => ['required', 'string', 'max:200'],
        ]);

        $nonEmptyCards = array_values(array_filter(
            $validated['services']['cards'],
            static fn (array $c): bool => trim($c['title']) !== '' || trim($c['icon']) !== '' || ($c['bullets'] ?? []) !== []
        ));

        if ($nonEmptyCards === []) {
            throw ValidationException::withMessages([
                'services.cards' => __('Add at least one service card with a title.'),
            ]);
        }

        $validated['services']['cards'] = array_map(static function (array $card): array {
            return [
                'icon' => trim((string) $card['icon']),
                'title' => trim((string) $card['title']),
                'bullets' => array_values(array_filter(array_map(
                    static fn (mixed $line): string => trim((string) $line),
                    $card['bullets'] ?? []
                ))),
            ];
        }, $nonEmptyCards);

        $validated['contact']['cards'] = array_values(array_map(static function (array $card): array {
            return [
                'icon' => trim((string) $card['icon']),
                'title' => trim((string) $card['title']),
                'body' => trim((string) $card['body']),
                'href' => trim((string) ($card['href'] ?? '')),
            ];
        }, $validated['contact']['cards'] ?? []));

        $validated['footer'] = [
            'brand' => trim((string) $validated['footer']['brand']),
            'location' => trim((string) $validated['footer']['location']),
            'copyright_year' => trim((string) $validated['footer']['copyright_year']),
            'rights' => trim((string) $validated['footer']['rights']),
            'developed_by' => trim((string) $validated['footer']['developed_by']),
        ];
        $validated['brand_short'] = trim((string) ($validated['brand_short'] ?? ''));

        unset($validated['about']['stats']);
        unset(
            $validated['hero']['cta_label'],
            $validated['services']['heading'],
            $validated['about']['eyebrow'],
            $validated['contact']['eyebrow'],
            $validated['cta']['button_label'],
        );

        WebsiteContent::put($validated);

        return redirect()
            ->route('admin.website.homepage.edit')
            ->with('status', 'website-content-updated');
    }
}

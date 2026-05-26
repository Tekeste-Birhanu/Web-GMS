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
    public function edit(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['homepage', 'payment-accounts', 'settings'], true)
            ? $request->query('tab')
            : 'homepage';

        $testimonials = ServiceRequestFeedback::query()
            ->approvedForHomepage()
            ->with(['customer:id,name', 'serviceRequest:id,vehicle_plate'])
            ->orderByDesc('homepage_approved_at')
            ->limit(6)
            ->get();

        $appSettings = [
            'app_name' => config('app.name', 'Garage Management System'),
            'app_logo_url' => WebsiteContent::get()['app_logo_url'] ?? '',
            'app_favicon_url' => WebsiteContent::get()['app_favicon_url'] ?? '',
            'contact_email' => config('mail.from.address', ''),
            'primary_color' => WebsiteContent::get()['primary_color'] ?? '#008080',
        ];

        return view('admin.website.homepage-edit', [
            'tab'          => $tab,
            'content'      => WebsiteContent::get(),
            'testimonials' => $testimonials,
            'methods'      => \App\Support\GaragePaymentSettings::getCustomerMethods(),
            'appSettings'  => $appSettings,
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

        unset($validated['about']['stats']);
        unset(
            $validated['hero']['cta_label'],
            $validated['services']['heading'],
            $validated['about']['eyebrow'],
            $validated['contact']['eyebrow'],
            $validated['cta']['button_label'],
        );

        // Preserve existing page_title and brand_name from current content
        $currentContent = WebsiteContent::get();
        $validated['page_title'] = $currentContent['page_title'] ?? 'Rohobot Garage';
        $validated['brand_name'] = $currentContent['brand_name'] ?? 'Rohobot Garage';

        WebsiteContent::put($validated);

        return redirect()
            ->route('admin.website.homepage.edit')
            ->with('status', 'website-content-updated');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'brand_name' => ['required', 'string', 'max:120'],
            'app_name' => ['required', 'string', 'max:100'],
            'app_logo' => ['nullable', 'file', 'image', 'max:2048', 'mimes:png,jpg,jpeg,svg'],
            'app_favicon' => ['nullable', 'file', 'image', 'max:1024', 'mimes:png,ico'],
            'contact_email' => ['required', 'email', 'max:255'],
            'primary_color' => ['nullable', 'string', 'max:20', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        // Store in WebsiteContent
        $currentContent = WebsiteContent::get();
        $currentContent['page_title'] = $validated['brand_name']; // Use brand_name as page_title
        $currentContent['brand_name'] = $validated['brand_name'];
        
        // Handle logo upload
        if ($request->hasFile('app_logo')) {
            // Delete old logo if exists
            if (!empty($currentContent['app_logo_url']) && \Storage::disk('public')->exists($currentContent['app_logo_url'])) {
                \Storage::disk('public')->delete($currentContent['app_logo_url']);
            }
            
            $logoPath = $request->file('app_logo')->store('branding', 'public');
            $currentContent['app_logo_url'] = \Storage::disk('public')->url($logoPath);
        }
        
        // Handle favicon upload
        if ($request->hasFile('app_favicon')) {
            // Delete old favicon if exists
            if (!empty($currentContent['app_favicon_url']) && \Storage::disk('public')->exists($currentContent['app_favicon_url'])) {
                \Storage::disk('public')->delete($currentContent['app_favicon_url']);
            }
            
            $faviconPath = $request->file('app_favicon')->store('branding', 'public');
            $currentContent['app_favicon_url'] = \Storage::disk('public')->url($faviconPath);
        }
        
        $currentContent['primary_color'] = $validated['primary_color'] ?? '#008080';
        WebsiteContent::put($currentContent);

        // Update .env file for app name and contact email
        $this->updateEnvFile([
            'APP_NAME' => $validated['app_name'],
            'MAIL_FROM_ADDRESS' => $validated['contact_email'],
        ]);

        return redirect()
            ->route('admin.website.homepage.edit', ['tab' => 'settings'])
            ->with('status', 'app-settings-updated');
    }

    private function updateEnvFile(array $data): void
    {
        $envPath = base_path('.env');
        
        if (!file_exists($envPath)) {
            return;
        }

        $envContent = file_get_contents($envPath);

        foreach ($data as $key => $value) {
            // Escape value if it contains spaces or special characters
            $escapedValue = $this->escapeEnvValue($value);
            
            // Check if key exists
            if (preg_match("/^{$key}=.*/m", $envContent)) {
                // Update existing key
                $envContent = preg_replace(
                    "/^{$key}=.*/m",
                    "{$key}={$escapedValue}",
                    $envContent
                );
            } else {
                // Append new key
                $envContent .= "\n{$key}={$escapedValue}";
            }
        }

        file_put_contents($envPath, $envContent);
    }

    private function escapeEnvValue(string $value): string
    {
        // If value contains spaces or special characters, wrap in quotes
        if (preg_match('/\s/', $value) || preg_match('/[#$&*(){}[\]|\\\\]/', $value)) {
            return '"' . str_replace('"', '\\"', $value) . '"';
        }
        
        return $value;
    }
}

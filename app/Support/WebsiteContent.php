<?php

namespace App\Support;

use App\Models\SiteContent;

class WebsiteContent
{
    public const KEY = 'website';

    private static ?string $memoizedBrandName = null;

    public static function defaults(): array
    {
        return [
            'page_title' => 'Rohobot Garage',
            'brand_name' => 'Rohobot Garage',
            'brand_short' => 'Rohobot',
            'hero' => [
                'title' => 'Requests, inventory, approvals - One dashboard.',
                'lead' => 'Rohobot Garage connects reception, mechanics, inventory, and finance so every vehicle moves through intake, repair, billing, and handover with clear status updates.',
                'image_url' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuBak3YV32x_srRFzH0Zw5zeCuY7rK8Scl2BjjeNANQYruliKRAyH64Pky8DH5W92DsX1SR1YdFaXgzpn2zJGFbKknLcAUMhtDjUUQWyllEjDKP3Mq22dzaowLyoTUg4xKpWFTN34Fr0UpC4Ah8dwomDJFKVOojW_BK80hfL41BOgxr1Hnb7fFWMM5GDYCEHGZn-a2mhp1es6_Aa_oF9sKEK2YIKMvVXmxEmv0gnGu2ZcmqttmneQwShxVD9cDOLFGm7buEdLvXtb0o',
            ],
            'services' => [
                'cards' => [
                    [
                        'icon' => 'engineering',
                        'title' => 'Repair & Maintenance',
                        'bullets' => [
                            'Oil changes & fluid services',
                            'Brake, suspension & wheel work',
                            'Engine diagnostics & tune-ups',
                            'Electrical, AC & battery services',
                            'Scheduled maintenance packages',
                        ],
                    ],
                    [
                        'icon' => 'query_stats',
                        'title' => 'Job Tracking & Scheduling',
                        'bullets' => [
                            'Vehicle check-in & service logging',
                            'Technician assignment & estimated timelines',
                            'Repair progress tracking & approvals',
                            'Customer updates & pickup scheduling',
                        ],
                    ],
                    [
                        'icon' => 'analytics',
                        'title' => 'Parts & Billing',
                        'bullets' => [
                            'Parts inventory & low-stock alerts',
                            'Purchase orders & supplier tracking',
                            'Invoice creation & payment tracking',
                            'Daily summaries & audit-friendly records',
                        ],
                    ],
                ],
            ],
            'about' => [
                'heading' => 'Built for organized, transparent garage service',
                'body' => 'Rohobot Garage brings reception, mechanics, inventory, and finance into one clear workflow so customers get faster updates, teams avoid handoff errors, and every vehicle stays visible from intake to pickup.',
                'image' => 'images/about.png',
            ],
            'contact' => [
                'heading' => 'Get in touch with Rohobot Garage',
                'intro' => 'Reach out for service updates, appointment questions, or garage support. We respond through email and phone during business hours.',
                'cards' => [
                    [
                        'icon' => 'mail',
                        'title' => 'Email',
                        'body' => 'rohobotgarage.app@gmail.com',
                        'href' => 'mailto:rohobotgarage.app@gmail.com',
                    ],
                    [
                        'icon' => 'call',
                        'title' => 'Phone',
                        'body' => '+251 91 234 5678',
                        'href' => 'tel:+251912345678',
                    ],
                    [
                        'icon' => 'schedule',
                        'title' => 'Business Hours',
                        'body' => 'Monday to Saturday, 8:30 AM - 6:00 PM',
                        'href' => '',
                    ],
                ],
            ],
            'cta' => [
                'title' => 'Ready to manage your garage in one system?',
                'body' => 'Use a single workflow for requests, inventory, approvals, invoices, and service history.',
            ],
            'footer' => [
                'brand' => 'Rohobot Garage',
                'location' => 'Hawassa, Ethiopia',
                'copyright_year' => '2026',
                'rights' => 'All rights reserved.',
                'developed_by' => 'Developed by Hawassa University.',
            ],
        ];
    }

    /**
     * CMS brand name shared across layouts, navigation, receipts, and marketing pages.
     * Memoized per request; cleared when website content is saved.
     */
    public static function brandName(): string
    {
        if (self::$memoizedBrandName !== null) {
            return self::$memoizedBrandName;
        }

        $trimmed = trim((string) (self::get()['brand_name'] ?? ''));

        self::$memoizedBrandName = $trimmed !== ''
            ? $trimmed
            : (string) config('app.name', 'Laravel');

        return self::$memoizedBrandName;
    }

    public static function get(): array
    {
        $record = SiteContent::query()
            ->where('key', self::KEY)
            ->first();

        $payload = $record?->payload;
        $storedContact = [];
        if (is_array($payload) && isset($payload['contact']) && is_array($payload['contact'])) {
            $storedContact = $payload['contact'];
        }
        $storedPayloadHasContactCards = array_key_exists('cards', $storedContact);

        $merged = array_replace_recursive(self::defaults(), is_array($payload) ? $payload : []);

        // array_replace_recursive keeps extra numeric indices from defaults when the saved payload has
        // fewer list items (e.g. user deleted cards). Replace whole lists from stored payload when present.
        if (is_array($payload)) {
            if (isset($payload['services']['cards']) && is_array($payload['services']['cards'])) {
                $merged['services']['cards'] = $payload['services']['cards'];
            }
            if (isset($payload['contact']['cards']) && is_array($payload['contact']['cards'])) {
                $merged['contact']['cards'] = $payload['contact']['cards'];
            }
        }

        $merged['services']['cards'] = self::normalizeServiceCards($merged['services']['cards'] ?? []);
        unset($merged['about']['stats']);
        unset(
            $merged['hero']['cta_label'],
            $merged['services']['heading'],
            $merged['about']['eyebrow'],
            $merged['contact']['eyebrow'],
            $merged['cta']['button_label'],
        );
        $merged['brand_short'] = trim((string) ($merged['brand_short'] ?? ''));
        if ($merged['brand_short'] === '') {
            $firstWord = preg_split('/\s+/', trim((string) ($merged['brand_name'] ?? '')), 2)[0] ?? '';
            $merged['brand_short'] = $firstWord !== '' ? $firstWord : self::defaults()['brand_short'];
        }
        $merged['contact'] = self::normalizeContactSection($merged['contact'] ?? [], $storedPayloadHasContactCards);
        $merged['footer'] = self::normalizeFooter($merged['footer'] ?? []);

        return $merged;
    }

    /**
     * @return array{brand: string, location: string, copyright_year: string, rights: string, developed_by: string}
     */
    private static function normalizeFooter(mixed $footer): array
    {
        $defaults = self::defaults()['footer'];
        if (! is_array($footer)) {
            return $defaults;
        }

        return [
            'brand' => trim((string) ($footer['brand'] ?? '')) ?: $defaults['brand'],
            'location' => trim((string) ($footer['location'] ?? '')) ?: $defaults['location'],
            'copyright_year' => trim((string) ($footer['copyright_year'] ?? '')) ?: $defaults['copyright_year'],
            'rights' => trim((string) ($footer['rights'] ?? '')) ?: $defaults['rights'],
            'developed_by' => trim((string) ($footer['developed_by'] ?? '')) ?: $defaults['developed_by'],
        ];
    }

    public static function put(array $payload): void
    {
        self::$memoizedBrandName = null;

        SiteContent::query()->updateOrCreate(
            ['key' => self::KEY],
            ['payload' => $payload]
        );
    }

    /**
     * @return list<array{icon: string, title: string, bullets: list<string>}>
     */
    private static function normalizeServiceCards(mixed $cards): array
    {
        if (! is_array($cards)) {
            return self::defaults()['services']['cards'];
        }

        $out = [];
        foreach ($cards as $card) {
            if (! is_array($card)) {
                continue;
            }
            $icon = trim((string) ($card['icon'] ?? ''));
            $title = trim((string) ($card['title'] ?? ''));
            $bullets = $card['bullets'] ?? [];
            if (! is_array($bullets)) {
                $bullets = [];
            }
            $bullets = array_values(array_filter(array_map(static function ($line): string {
                return trim((string) $line);
            }, $bullets)));
            if ($icon === '' && $title === '' && $bullets === []) {
                continue;
            }
            $out[] = [
                'icon' => self::coerceServiceIcon($icon !== '' ? $icon : 'build'),
                'title' => $title,
                'bullets' => $bullets,
            ];
        }

        return $out !== [] ? $out : self::defaults()['services']['cards'];
    }

    /**
     * @param  array<string, mixed>  $contact
     * @return array{heading: string, intro: string, cards: list<array{icon: string, title: string, body: string, href: string}>}
     */
    private static function normalizeContactSection(array $contact, bool $storedPayloadHadCardsKey): array
    {
        $defaults = self::defaults()['contact'];
        $heading = trim((string) ($contact['heading'] ?? $defaults['heading']));
        $intro = trim((string) ($contact['intro'] ?? $defaults['intro']));

        if ($storedPayloadHadCardsKey) {
            $rawCards = $contact['cards'] ?? [];
            $rawCards = is_array($rawCards) ? $rawCards : [];
        } else {
            $rawCards = self::legacyContactToCards($contact);
        }

        $cards = self::normalizeContactCardsList($rawCards);
        if ($cards === []) {
            $cards = $defaults['cards'];
        }

        return [
            'heading' => $heading !== '' ? $heading : $defaults['heading'],
            'intro' => $intro !== '' ? $intro : $defaults['intro'],
            'cards' => $cards,
        ];
    }

    /**
     * Migrate old fixed email / phone / hours fields into cards.
     *
     * @param  array<string, mixed>  $contact
     * @return list<array{icon: string, title: string, body: string, href: string}>
     */
    private static function legacyContactToCards(array $contact): array
    {
        $email = trim((string) ($contact['email'] ?? ''));
        $emailLabel = trim((string) ($contact['email_label'] ?? '')) ?: 'Email';
        $phone = trim((string) ($contact['phone'] ?? ''));
        $phoneLabel = trim((string) ($contact['phone_label'] ?? '')) ?: 'Phone';
        $phoneHref = preg_replace('/\s+/', '', (string) ($contact['phone_href'] ?? ''));
        $hours = trim((string) ($contact['hours'] ?? ''));
        $hoursLabel = trim((string) ($contact['hours_label'] ?? '')) ?: 'Business Hours';

        $telHref = $phoneHref !== '' ? $phoneHref : preg_replace('/\s+/', '', $phone);

        return [
            [
                'icon' => 'mail',
                'title' => $emailLabel,
                'body' => $email,
                'href' => $email !== '' ? 'mailto:'.$email : '',
            ],
            [
                'icon' => 'call',
                'title' => $phoneLabel,
                'body' => $phone,
                'href' => $telHref !== '' ? 'tel:'.$telHref : '',
            ],
            [
                'icon' => 'schedule',
                'title' => $hoursLabel,
                'body' => $hours,
                'href' => '',
            ],
        ];
    }

    /**
     * @return list<array{icon: string, title: string, body: string, href: string}>
     */
    private static function normalizeContactCardsList(mixed $cards): array
    {
        if (! is_array($cards)) {
            return [];
        }

        $out = [];
        foreach ($cards as $card) {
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
            $out[] = [
                'icon' => self::coerceContactIcon($icon !== '' ? $icon : 'mail'),
                'title' => $title,
                'body' => $body,
                'href' => $href,
            ];
        }

        return $out;
    }

    private static function coerceServiceIcon(string $slug): string
    {
        $allowed = array_keys(config('marketing_icons.service_icons', []));
        if ($allowed === []) {
            return 'build';
        }
        $slug = trim($slug);
        if ($slug !== '' && in_array($slug, $allowed, true)) {
            return $slug;
        }

        return in_array('build', $allowed, true) ? 'build' : $allowed[0];
    }

    private static function coerceContactIcon(string $slug): string
    {
        $allowed = array_keys(config('marketing_icons.contact_icons', []));
        if ($allowed === []) {
            return 'mail';
        }
        $slug = trim($slug);
        if ($slug !== '' && in_array($slug, $allowed, true)) {
            return $slug;
        }

        return in_array('mail', $allowed, true) ? 'mail' : $allowed[0];
    }
}

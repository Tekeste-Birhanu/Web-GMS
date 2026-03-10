<?php

namespace App\Support;

use App\Models\SiteContent;

class HomepageContent
{
    public const KEY = 'homepage';

    public static function defaults(): array
    {
        $defaults = [
            'brand_name' => 'Rohobot Garage',
            'page_title' => 'Rohobot Garage - Hawassa, Ethiopia',
            'location_badge' => 'Hawassa, Ethiopia',
            'hero_title' => 'Professional garage service, delivered with speed and trust.',
            'hero_lead' => 'Rohobot Garage uses a modern service workflow to manage customer requests, technician coordination, inventory handoff, and final delivery with full operational clarity.',
            'metric_1_value' => '5+',
            'metric_1_label' => 'Role Workflows',
            'metric_2_value' => '24/7',
            'metric_2_label' => 'Request Visibility',
            'metric_3_value' => '1',
            'metric_3_label' => 'Unified Platform',
            'panel_title' => 'Why customers choose Rohobot Garage',
            'panel_body' => 'Our service model combines skilled technicians with a structured digital workflow, so each vehicle gets reliable attention from intake to handover.',
            'panel_item_1' => 'Clear service stages and status updates',
            'panel_item_2' => 'Reliable parts and controlled handoff process',
            'panel_item_3' => 'Consistent quality checks before delivery',
            'panel_item_4' => 'Professional communication with customers',
            'section_title' => 'What makes our operation dependable',
            'section_sub' => 'We focus on operational discipline, customer confidence, and measurable daily performance.',
            'card_1_title' => 'Structured Service Lifecycle',
            'card_1_body' => 'Every job follows a clear path: request, diagnosis, approval, service execution, and final handover.',
            'card_2_title' => 'Inventory Coordination',
            'card_2_body' => 'Part movement is tracked in-app to reduce delays and ensure technicians get what they need on time.',
            'card_3_title' => 'Operational Transparency',
            'card_3_body' => 'Reception, mechanics, and inventory teams work from one platform to reduce miscommunication.',
            'card_4_title' => 'Customer Confidence',
            'card_4_body' => 'Customers receive a predictable experience through clear status progression and professional follow-up.',
            'card_5_title' => 'Quality Delivery',
            'card_5_body' => 'Before handover, completed work is validated against service notes and requested outcomes.',
            'card_6_title' => 'Future-Ready Operations',
            'card_6_body' => 'The platform supports reporting, accountability, and growth as garage demand increases.',
            'final_title' => 'Book your next service with confidence.',
            'final_sub' => 'Rohobot Garage, Hawassa - modern workflow, professional execution.',
            'footer_left' => 'Rohobot Garage - Hawassa, Ethiopia',
            'footer_right' => 'web-gms@rohobot.local',
        ];

        $defaults['cards'] = [
            ['title' => $defaults['card_1_title'], 'body' => $defaults['card_1_body']],
            ['title' => $defaults['card_2_title'], 'body' => $defaults['card_2_body']],
            ['title' => $defaults['card_3_title'], 'body' => $defaults['card_3_body']],
            ['title' => $defaults['card_4_title'], 'body' => $defaults['card_4_body']],
            ['title' => $defaults['card_5_title'], 'body' => $defaults['card_5_body']],
            ['title' => $defaults['card_6_title'], 'body' => $defaults['card_6_body']],
        ];

        return $defaults;
    }

    public static function get(): array
    {
        $record = SiteContent::query()
            ->where('key', self::KEY)
            ->first();

        $payload = $record?->payload;

        $merged = array_replace(self::defaults(), is_array($payload) ? $payload : []);

        $cards = $merged['cards'] ?? [];
        if (! is_array($cards) || $cards === []) {
            $cards = [
                ['title' => $merged['card_1_title'] ?? '', 'body' => $merged['card_1_body'] ?? ''],
                ['title' => $merged['card_2_title'] ?? '', 'body' => $merged['card_2_body'] ?? ''],
                ['title' => $merged['card_3_title'] ?? '', 'body' => $merged['card_3_body'] ?? ''],
                ['title' => $merged['card_4_title'] ?? '', 'body' => $merged['card_4_body'] ?? ''],
                ['title' => $merged['card_5_title'] ?? '', 'body' => $merged['card_5_body'] ?? ''],
                ['title' => $merged['card_6_title'] ?? '', 'body' => $merged['card_6_body'] ?? ''],
            ];
        }

        $merged['cards'] = array_values(array_filter($cards, function ($card) {
            if (! is_array($card)) {
                return false;
            }
            $title = trim((string) ($card['title'] ?? ''));
            $body = trim((string) ($card['body'] ?? ''));
            return $title !== '' || $body !== '';
        }));

        return $merged;
    }

    public static function put(array $payload): void
    {
        SiteContent::query()->updateOrCreate(
            ['key' => self::KEY],
            ['payload' => $payload]
        );
    }
}

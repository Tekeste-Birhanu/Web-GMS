<?php

namespace App\Support;

use App\Models\SiteContent;

class GaragePaymentSettings
{
    public const KEY = 'garage_payment_methods';

    /**
     * Default cards shown when no admin-saved data exists.
     *
     * @return list<array{label: string, type: string, account_name: ?string, account_number: ?string, icon: string}>
     */
    public static function defaultCards(): array
    {
        $raw = config('services.garage_payments.customer_methods', []);
        if (! is_array($raw)) {
            return [];
        }

        // Support both indexed list and legacy keyed map from config
        $cards = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $cards[] = self::normalizeCard($row);
        }

        // Fallback: two blank cards so the UI always starts with something
        if (empty($cards)) {
            $cards = [
                ['label' => 'CBE', 'type' => 'Bank Transfer', 'account_name' => null, 'account_number' => null, 'icon' => 'bank'],
                ['label' => 'Telebirr', 'type' => 'Mobile Money', 'account_name' => null, 'account_number' => null, 'icon' => 'phone'],
            ];
        }

        return $cards;
    }

    /**
     * Returns the admin-saved list, falling back to defaults.
     *
     * @return list<array{label: string, type: string, account_name: ?string, account_number: ?string, icon: string}>
     */
    public static function getCustomerMethods(): array
    {
        $record = SiteContent::query()->where('key', self::KEY)->first();
        $payload = $record?->payload;

        $stored = is_array($payload) && isset($payload['cards']) && is_array($payload['cards'])
            ? $payload['cards']
            : null;

        // Legacy keyed format support
        if ($stored === null && is_array($payload) && isset($payload['customer_methods']) && is_array($payload['customer_methods'])) {
            $stored = array_values($payload['customer_methods']);
        }

        if (empty($stored)) {
            return self::defaultCards();
        }

        return array_values(array_map(
            static fn (mixed $row) => self::normalizeCard(is_array($row) ? $row : []),
            $stored
        ));
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     */
    public static function putCustomerMethods(array $cards): void
    {
        $normalized = array_values(array_map(
            static fn (mixed $row) => self::normalizeCard(is_array($row) ? $row : []),
            $cards
        ));

        SiteContent::query()->updateOrCreate(
            ['key' => self::KEY],
            ['payload' => ['cards' => $normalized]]
        );
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{label: string, type: string, account_name: ?string, account_number: ?string, icon: string}
     */
    public static function normalizeCard(array $row): array
    {
        $strOrNull = static function (mixed $v): ?string {
            if ($v === null) {
                return null;
            }
            $s = trim((string) $v);
            return $s === '' ? null : $s;
        };

        $icon = $strOrNull($row['icon'] ?? null);
        if (! in_array($icon, ['bank', 'phone'], true)) {
            $icon = 'bank';
        }

        return [
            'label'          => trim((string) ($row['label'] ?? '')),
            'type'           => trim((string) ($row['type'] ?? '')),
            'account_name'   => $strOrNull($row['account_name'] ?? null),
            'account_number' => $strOrNull($row['account_number'] ?? null),
            'icon'           => $icon,
        ];
    }
}

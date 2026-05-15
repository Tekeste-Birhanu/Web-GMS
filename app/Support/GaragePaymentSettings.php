<?php

namespace App\Support;

use App\Models\SiteContent;

class GaragePaymentSettings
{
    public const KEY = 'garage_payment_methods';

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function defaultCustomerMethods(): array
    {
        $raw = config('services.garage_payments.customer_methods', []);

        return is_array($raw) ? $raw : [];
    }

    /**
     * Config defaults merged with values saved by an admin.
     *
     * @return array<string, array{label: string, type: string, account_name: ?string, account_number: ?string, icon: ?string}>
     */
    public static function getCustomerMethods(): array
    {
        $defaults = self::defaultCustomerMethods();
        $record = SiteContent::query()->where('key', self::KEY)->first();
        $payload = $record?->payload;
        $stored = is_array($payload) && isset($payload['customer_methods']) && is_array($payload['customer_methods'])
            ? $payload['customer_methods']
            : [];

        $out = [];
        foreach ($defaults as $key => $defaultRow) {
            if (! is_string($key) || ! is_array($defaultRow)) {
                continue;
            }
            $row = is_array($stored[$key] ?? null) ? $stored[$key] : [];
            $out[$key] = self::normalizeMethodRow($row, $defaultRow);
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $methods
     */
    public static function putCustomerMethods(array $methods): void
    {
        $defaults = self::defaultCustomerMethods();
        $toStore = [];
        foreach ($defaults as $key => $defaultRow) {
            if (! is_string($key) || ! is_array($defaultRow)) {
                continue;
            }
            $row = $methods[$key] ?? [];
            $row = is_array($row) ? $row : [];
            $toStore[$key] = self::normalizeMethodRow($row, $defaultRow);
        }

        SiteContent::query()->updateOrCreate(
            ['key' => self::KEY],
            ['payload' => ['customer_methods' => $toStore]]
        );
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $fallback
     * @return array{label: string, type: string, account_name: ?string, account_number: ?string, icon: ?string}
     */
    private static function normalizeMethodRow(array $row, array $fallback): array
    {
        $label = trim((string) ($row['label'] ?? $fallback['label'] ?? ''));
        if ($label === '') {
            $label = trim((string) ($fallback['label'] ?? ''));
        }

        $type = trim((string) ($row['type'] ?? $fallback['type'] ?? ''));
        if ($type === '') {
            $type = trim((string) ($fallback['type'] ?? ''));
        }

        $accountName = $row['account_name'] ?? $fallback['account_name'] ?? null;
        $accountNumber = $row['account_number'] ?? $fallback['account_number'] ?? null;
        $icon = $row['icon'] ?? $fallback['icon'] ?? null;

        $strOrNull = static function (mixed $v): ?string {
            if ($v === null) {
                return null;
            }
            $s = trim((string) $v);

            return $s === '' ? null : $s;
        };

        $iconStr = $strOrNull($icon);
        if ($iconStr !== null && ! in_array($iconStr, ['bank', 'phone'], true)) {
            $iconStr = $strOrNull($fallback['icon'] ?? null) ?? 'bank';
        }

        return [
            'label' => $label,
            'type' => $type,
            'account_name' => $strOrNull($accountName),
            'account_number' => $strOrNull($accountNumber),
            'icon' => $iconStr,
        ];
    }
}

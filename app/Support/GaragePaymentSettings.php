<?php

namespace App\Support;

use App\Models\SiteContent;
use Illuminate\Support\Str;

class GaragePaymentSettings
{
    public const KEY = 'garage_payment_methods';

    /**
     * @return array<string, array{label: string, type: string, account_name: ?string, account_number: ?string, icon: string}>
     */
    public static function getCustomerMethods(): array
    {
        $record = SiteContent::query()->where('key', self::KEY)->first();
        $payload = $record?->payload;

        $stored = is_array($payload) && isset($payload['cards']) && is_array($payload['cards'])
            ? $payload['cards']
            : null;

        if ($stored === null && is_array($payload) && isset($payload['customer_methods']) && is_array($payload['customer_methods'])) {
            return self::methodsFromKeyedRows($payload['customer_methods']);
        }

        if (empty($stored)) {
            return self::defaultMethodsKeyed();
        }

        return self::keyCardRows($stored);
    }

    /**
     * @return list<string>
     */
    public static function getCustomerMethodKeys(): array
    {
        return array_keys(self::getCustomerMethods());
    }

    /**
     * @return array<string, array{label: string, type: string, account_name: ?string, account_number: ?string, icon: string}>
     */
    private static function defaultMethodsKeyed(): array
    {
        $raw = config('services.garage_payments.customer_methods', []);
        if (! is_array($raw) || $raw === []) {
            return self::keyCardRows([
                ['label' => 'CBE', 'type' => 'Bank Transfer', 'account_name' => null, 'account_number' => null, 'icon' => 'bank'],
                ['label' => 'Telebirr', 'type' => 'Mobile Money', 'account_name' => null, 'account_number' => null, 'icon' => 'phone'],
            ]);
        }

        return self::methodsFromKeyedRows($raw);
    }

    /**
     * @param  array<int|string, mixed>  $rows
     * @return array<string, array{label: string, type: string, account_name: ?string, account_number: ?string, icon: string}>
     */
    private static function methodsFromKeyedRows(array $rows): array
    {
        $keyed = [];

        foreach ($rows as $key => $row) {
            if (! is_array($row)) {
                continue;
            }

            $card = self::normalizeCard($row);
            $methodKey = is_string($key) && $key !== ''
                ? $key
                : self::resolveMethodKey($row, $card, count($keyed), $keyed);

            $keyed[$methodKey] = $card;
        }

        return $keyed;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, array{label: string, type: string, account_name: ?string, account_number: ?string, icon: string}>
     */
    private static function keyCardRows(array $rows): array
    {
        $keyed = [];

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $card = self::normalizeCard($row);
            $keyed[self::resolveMethodKey($row, $card, (int) $index, $keyed)] = $card;
        }

        return $keyed;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array{label: string, type: string, account_name: ?string, account_number: ?string, icon: string}  $card
     * @param  array<string, array{label: string, type: string, account_name: ?string, account_number: ?string, icon: string}>  $existing
     */
    private static function resolveMethodKey(array $row, array $card, int $index, array $existing): string
    {
        $explicit = trim((string) ($row['key'] ?? ''));
        if ($explicit !== '' && ! isset($existing[$explicit])) {
            return $explicit;
        }

        $configMethods = config('services.garage_payments.customer_methods', []);
        if (is_array($configMethods)) {
            foreach ($configMethods as $configKey => $configRow) {
                if (! is_string($configKey) || ! is_array($configRow) || isset($existing[$configKey])) {
                    continue;
                }

                $configLabel = trim((string) ($configRow['label'] ?? ''));
                if ($configLabel !== '' && strcasecmp($configLabel, $card['label']) === 0) {
                    return $configKey;
                }
            }
        }

        $base = Str::slug($card['label'] !== '' ? $card['label'] : 'method');
        if ($base === '') {
            $base = 'method';
        }

        $candidate = $base;
        $suffix = 2;
        while (isset($existing[$candidate])) {
            $candidate = $base.'_'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     */
    public static function putCustomerMethods(array $cards): void
    {
        $keyed = self::keyCardRows($cards);
        $normalized = [];

        foreach ($keyed as $key => $card) {
            $normalized[] = array_merge($card, ['key' => $key]);
        }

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

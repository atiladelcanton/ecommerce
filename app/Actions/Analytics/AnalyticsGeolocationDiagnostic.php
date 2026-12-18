<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class AnalyticsGeolocationDiagnostic
{
    public const RESOLUTION_KEY = 'analytics:geolocation:last_resolution';

    public const PERSISTENCE_KEY = 'analytics:geolocation:last_persistence';

    private const TTL_DAYS = 7;

    private const OUTCOMES = [
        'resolved', 'disabled_server', 'disabled_admin', 'untrusted_origin',
        'invalid_or_missing_country', 'missing_headers',
    ];

    private const TRUST_REASONS = ['cloudflare_peer', 'shared_secret', 'untrusted'];

    /** @param array<string, mixed> $snapshot */
    public static function recordResolution(array $snapshot): void
    {
        self::write(self::RESOLUTION_KEY, self::sanitizeResolution($snapshot));
    }

    /** @param array<string, mixed> $values */
    public static function recordPersistence(array $values, string $source): void
    {
        self::write(self::PERSISTENCE_KEY, self::sanitizePersistence($values, $source));
    }

    /** @return array<string, mixed>|null */
    public static function lastResolution(): ?array
    {
        return self::read(self::RESOLUTION_KEY);
    }

    /** @return array<string, mixed>|null */
    public static function lastPersistence(): ?array
    {
        return self::read(self::PERSISTENCE_KEY);
    }

    public static function forget(): void
    {
        try {
            $cache = Cache::store('database');
            $cache->forget(self::RESOLUTION_KEY);
            $cache->forget(self::PERSISTENCE_KEY);
        } catch (Throwable) {
            // Diagnostics must never affect analytics or the storefront.
        }
    }

    /** @param array<string, mixed> $data */
    private static function write(string $key, array $data): void
    {
        try {
            Cache::store('database')->put($key, $data, CarbonImmutable::now()->addDays(self::TTL_DAYS));
        } catch (Throwable) {
            // Diagnostics must never affect analytics or the storefront.
        }
    }

    /** @return array<string, mixed>|null */
    private static function read(string $key): ?array
    {
        try {
            $value = Cache::store('database')->get($key);

            return is_array($value) ? $value : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    private static function sanitizeResolution(array $snapshot): array
    {
        $provider = static fn (mixed $value): string => in_array($value, ['none', 'cloudflare'], true) ? $value : 'none';
        $bool = static fn (mixed $value): bool => $value === true;
        $trustReason = in_array($snapshot['trust_reason'] ?? null, self::TRUST_REASONS, true)
            ? $snapshot['trust_reason'] : 'untrusted';
        $outcome = in_array($snapshot['outcome'] ?? null, self::OUTCOMES, true)
            ? $snapshot['outcome'] : 'untrusted_origin';
        $headers = [];
        foreach (['CF-IPCountry', 'CF-Region', 'CF-Region-Code', 'CF-IPCity'] as $name) {
            $headers[$name] = $bool($snapshot['headers_present'][$name] ?? false);
        }
        $fields = [];
        foreach (['country_code', 'region_code', 'region_name', 'city'] as $name) {
            $field = is_array($snapshot['fields'][$name] ?? null) ? $snapshot['fields'][$name] : [];
            $valid = $bool($field['valid'] ?? false);
            $value = $valid ? self::cleanValue($name, $field['value'] ?? null) : null;
            $fields[$name] = [
                'present' => $bool($field['present'] ?? false),
                'valid' => $value !== null,
                'value' => $value,
            ];
        }

        return [
            'checked_at' => self::timestamp($snapshot['checked_at'] ?? null),
            'server_provider' => $provider($snapshot['server_provider'] ?? 'none'),
            'admin_provider' => $provider($snapshot['admin_provider'] ?? 'none'),
            'effective_provider' => $provider($snapshot['effective_provider'] ?? 'none'),
            'direct_peer_enabled' => $bool($snapshot['direct_peer_enabled'] ?? false),
            'shared_secret_configured' => $bool($snapshot['shared_secret_configured'] ?? false),
            'shared_secret_header_present' => $bool($snapshot['shared_secret_header_present'] ?? false),
            'shared_secret_valid' => $bool($snapshot['shared_secret_valid'] ?? false),
            'peer_present' => $bool($snapshot['peer_present'] ?? false),
            'peer_is_cloudflare' => $bool($snapshot['peer_is_cloudflare'] ?? false),
            'peer_is_trusted_proxy' => $bool($snapshot['peer_is_trusted_proxy'] ?? false),
            'trusted' => $bool($snapshot['trusted'] ?? false),
            'trust_reason' => $trustReason,
            'headers_present' => $headers,
            'fields' => $fields,
            'outcome' => $outcome,
        ];
    }

    /** @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    private static function sanitizePersistence(array $values, string $source): array
    {
        $geo = [];
        foreach (['country_code', 'region_code', 'region_name', 'city'] as $name) {
            $geo[$name] = self::cleanValue($name, $values[$name] ?? null);
        }

        return [
            'recorded_at' => CarbonImmutable::now('UTC')->toIso8601String(),
            'source' => in_array($source, ['session_created', 'session_backfilled'], true) ? $source : 'session_created',
            'written' => array_filter($geo, static fn (?string $value): bool => $value !== null) !== [],
        ] + $geo;
    }

    private static function cleanValue(string $name, mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if ($name === 'country_code') {
            $value = strtoupper($value);

            return preg_match('/\A[A-Z]{2}\z/D', $value) === 1 && ! in_array($value, ['XX', 'T1'], true) ? $value : null;
        }
        $limit = $name === 'region_code' ? 12 : 80;

        return mb_strlen($value) <= $limit && preg_match("/\\A[\\pL\\pM0-9 .'-]+\\z/u", $value) === 1 ? $value : null;
    }

    private static function timestamp(mixed $value): string
    {
        return is_string($value) && $value !== ''
            ? $value
            : CarbonImmutable::now('UTC')->toIso8601String();
    }
}

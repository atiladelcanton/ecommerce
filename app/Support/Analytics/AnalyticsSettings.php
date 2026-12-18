<?php

declare(strict_types=1);

namespace App\Support\Analytics;

use App\Domain\Settings\Models\StoreSetting;
use Throwable;

final class AnalyticsSettings
{
    public static function enabled(): bool
    {
        if (! config('analytics.enabled')) {
            return false;
        }

        try {
            return StoreSetting::query()->find(StoreSetting::MAIN_ID)?->analytics_enabled ?? true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function excludeAdmins(): bool
    {
        return self::settings()?->analytics_exclude_admins ?? (bool) config('analytics.exclude_admins', true);
    }

    public static function excludeBots(): bool
    {
        return self::settings()?->analytics_exclude_bots ?? (bool) config('analytics.exclude_bots', true);
    }

    public static function retentionDays(): int
    {
        $configured = self::settings()?->analytics_retention_days ?? config('analytics.retention_days', 90);

        return max(1, min(365, (int) $configured));
    }

    public static function consolidatedRetentionMonths(): int
    {
        $configured = self::settings()?->analytics_consolidated_retention_months
            ?? config('analytics.consolidated_retention_months', 24);

        return max(1, min(36, (int) $configured));
    }

    public static function configuredGeolocationProvider(): string
    {
        $provider = config('analytics.geolocation_provider', 'none');

        return in_array($provider, ['none', 'cloudflare'], true) ? $provider : 'none';
    }

    public static function adminGeolocationProvider(): string
    {
        $provider = self::options()['geolocation_provider'] ?? 'none';

        return in_array($provider, ['none', 'cloudflare'], true) ? $provider : 'none';
    }

    public static function geolocationProvider(): string
    {
        return self::configuredGeolocationProvider() === 'cloudflare' && self::adminGeolocationProvider() === 'cloudflare'
            ? 'cloudflare' : 'none';
    }

    public static function options(): array
    {
        return (self::settings()?->analytics_options ?? []) + [
            'geolocation_provider' => config('analytics.geolocation_provider', 'none'),
            'monitor_engagement' => true,
            'session_minutes' => (int) config('analytics.session_minutes', 30),
            'flush_seconds' => (int) config('analytics.flush_seconds', 15),
            'batch_size' => (int) config('analytics.batch_size', 20),
            'heartbeat_seconds' => (int) config('analytics.heartbeat_seconds', 60),
            'abandonment_hours' => (int) config('analytics.abandonment_hours', 24),
        ];
    }

    public static function abandonmentHours(): int
    {
        return max(1, min(168, (int) self::options()['abandonment_hours']));
    }

    public static function technicalCollectionEnabled(): bool
    {
        return (bool) config('analytics.enabled');
    }

    private static function settings(): ?StoreSetting
    {
        try {
            return StoreSetting::query()->find(StoreSetting::MAIN_ID);
        } catch (Throwable) {
            return null;
        }
    }
}

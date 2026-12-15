<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

final class AnalyticsGuard
{
    public static function at(?CarbonInterface $at = null): string
    {
        return CarbonImmutable::instance($at ?? CarbonImmutable::now())->utc()->format('Y-m-d H:i:s.v');
    }

    public static function attempt(Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable) {
            try {
                if (Cache::store('file')->add('analytics:log-failure', true, 300)) {
                    Log::warning('Analytics operation unavailable.');
                }
            } catch (Throwable) {
                // Analytics must not propagate storage or log failures.
            }

            return null;
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Console;

use App\Support\Analytics\AnalyticsSettings;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

final class AnalyticsMaintenance
{
    public const LOCK = 'analytics:maintenance:lock';

    public const PRUNE = 'prune';

    public const RECONCILE = 'reconcile';

    public const CONSOLIDATE = 'consolidate';

    public static function retentionDays(): int
    {
        return max(1, AnalyticsSettings::retentionDays());
    }

    public static function consolidatedRetentionMonths(): int
    {
        return max(1, AnalyticsSettings::consolidatedRetentionMonths());
    }

    public static function statusKey(string $task, string $outcome): string
    {
        return "analytics:maintenance:{$task}:last_{$outcome}";
    }

    /** @param Closure(): array<string, int> $work */
    public function run(Command $command, string $task, Closure $work): int
    {
        try {
            $cache = Cache::store('database');
            $lock = $cache->lock(self::LOCK, 3600);

            // Both scheduled and manual runs acquire the same lock at the command boundary.
            $exit = $lock->get(function () use ($command, $task, $work, $cache): int {
                try {
                    $counts = $work();

                    if (! $cache->forever(self::statusKey($task, 'success'), [
                        'at' => now('UTC')->toIso8601String(),
                        'counts' => $counts,
                    ])) {
                        throw new RuntimeException('Unable to persist maintenance status.');
                    }

                    foreach ($counts as $name => $count) {
                        $command->line("{$name}: {$count}");
                    }

                    return Command::SUCCESS;
                } catch (Throwable) {
                    // Exception messages can contain SQL bindings or identifying information.
                    $cache->forever(self::statusKey($task, 'failure'), [
                        'at' => now('UTC')->toIso8601String(),
                        'code' => 'maintenance_failed',
                    ]);
                    $command->error('Analytics maintenance failed.');

                    return Command::FAILURE;
                }
            });

            if ($exit === false) {
                $command->warn('Analytics maintenance is already running; skipped.');

                return Command::SUCCESS;
            }

            return $exit;
        } catch (Throwable) {
            $command->error('Analytics maintenance could not coordinate through the database cache.');

            return Command::FAILURE;
        }
    }
}

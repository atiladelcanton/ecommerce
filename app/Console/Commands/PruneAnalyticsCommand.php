<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Analytics\ConsolidateAnalyticsAction;
use App\Console\AnalyticsMaintenance;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class PruneAnalyticsCommand extends Command
{
    protected $signature = 'analytics:prune';

    protected $description = 'Prune analytics records past their retention window';

    private const BATCH_SIZE = 200;

    private const MAX_BATCHES_PER_TABLE = 10;

    public function handle(AnalyticsMaintenance $maintenance): int
    {
        return $maintenance->run($this, AnalyticsMaintenance::PRUNE, function (): array {
            // Consolidate before deleting raw rows. The deletion queries also require a daily fact,
            // so a failed or interrupted consolidation can never silently erase reportable history.
            app(ConsolidateAnalyticsAction::class)->execute();

            $now = now('UTC');
            $cutoff = $now->copy()->subDays(AnalyticsMaintenance::retentionDays())->format('Y-m-d H:i:s.v');
            $dailyCutoff = CarbonImmutable::now((string) config('app.timezone', 'America/Sao_Paulo'))
                ->subMonthsNoOverflow(AnalyticsMaintenance::consolidatedRetentionMonths())
                ->toDateString();

            $counts = [
                'events' => $this->prune(DB::table('analytics_events')
                    ->where('received_at', '<=', $cutoff)
                    ->whereExists(DB::table('analytics_daily_events')->whereColumn('event_uuid', 'analytics_events.event_uuid'))),
                'attributions' => $this->prune(DB::table('analytics_order_attributions')->where('created_at', '<=', $cutoff), 'order_id'),
                'sessions' => $this->prune(DB::table('analytics_sessions')
                    ->where('last_activity_at', '<=', $cutoff)
                    ->whereExists(DB::table('analytics_daily_sessions')->whereColumn('session_id', 'analytics_sessions.id'))
                    ->whereNotExists(DB::table('analytics_events')->whereColumn('session_id', 'analytics_sessions.id'))
                    ->whereNotExists(DB::table('analytics_order_attributions')->whereColumn('session_id', 'analytics_sessions.id'))),
                'visitors' => $this->prune(DB::table('analytics_visitors')
                    ->where(function (Builder $query) use ($cutoff, $now): void {
                        $nowText = $now->format('Y-m-d H:i:s.v');
                        $query->where(fn (Builder $active) => $active->whereNull('revoked_at')
                            ->where(fn (Builder $expired) => $expired->where('last_seen_at', '<=', $cutoff)
                                ->orWhere('identity_expires_at', '<=', $nowText)))
                            ->orWhere(fn (Builder $revoked) => $revoked->whereNotNull('revoked_at')
                                ->where('identity_expires_at', '<=', $nowText));
                    })
                    ->whereNotExists(DB::table('analytics_sessions')->whereColumn('visitor_id', 'analytics_visitors.id'))),
            ];

            foreach ([
                'daily_events' => DB::table('analytics_daily_events')->where('date', '<', $dailyCutoff),
                'daily_sessions' => DB::table('analytics_daily_sessions')->where('date', '<', $dailyCutoff),
            ] as $name => $query) {
                $deleted = $this->prune($query);
                if ($deleted > 0) {
                    $counts[$name] = $deleted;
                }
            }

            return $counts;
        });
    }

    private function prune(Builder $eligible, string $key = 'id'): int
    {
        $deleted = 0;
        $cursor = 0;

        for ($batch = 0; $batch < self::MAX_BATCHES_PER_TABLE; $batch++) {
            $ids = (clone $eligible)->useWritePdo()->where($key, '>', $cursor)
                ->orderBy($key)->limit(self::BATCH_SIZE)->pluck($key);

            if ($ids->isEmpty()) {
                break;
            }

            $cursor = $ids->last();
            $deleted += DB::transaction(function () use ($eligible, $key, $ids): int {
                // Lock parents before rechecking children so concurrent FK inserts cannot be cascaded away.
                DB::table($eligible->from)->whereIn($key, $ids)->orderBy($key)->lockForUpdate()->pluck($key);

                return (clone $eligible)->whereIn($key, $ids)->delete();
            }, 3);
        }

        return $deleted;
    }
}

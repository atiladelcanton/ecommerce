<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\AnalyticsMaintenance;
use App\Support\Analytics\AnalyticsSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class DiagnoseAnalyticsCommand extends Command
{
    protected $signature = 'analytics:diagnose';

    protected $description = 'Show analytics configuration and aggregate maintenance status';

    public function handle(): int
    {
        $retentionDays = AnalyticsMaintenance::retentionDays();
        $this->line('Analytics enabled: '.(AnalyticsSettings::enabled() ? 'yes' : 'no'));
        $this->line('Technical collection enabled: '.(AnalyticsSettings::technicalCollectionEnabled() ? 'yes' : 'no'));
        $this->line("Retention (days): {$retentionDays}");
        $this->line('Consolidated retention (months): '.AnalyticsMaintenance::consolidatedRetentionMonths());

        try {
            $cache = Cache::store('database');
            foreach ([AnalyticsMaintenance::PRUNE, AnalyticsMaintenance::RECONCILE, AnalyticsMaintenance::CONSOLIDATE] as $task) {
                foreach (['success', 'failure'] as $outcome) {
                    $status = $cache->get(AnalyticsMaintenance::statusKey($task, $outcome));
                    $this->line("{$task} last {$outcome}: ".($status['at'] ?? 'not recorded'));
                    foreach ($status['counts'] ?? [] as $name => $count) {
                        $this->line("  {$name}: {$count}");
                    }
                }
            }

            foreach (['analytics_events', 'analytics_sessions', 'analytics_visitors', 'analytics_order_attributions', 'analytics_daily_events', 'analytics_daily_sessions'] as $table) {
                if (! Schema::hasTable($table)) {
                    $this->warn('Analytics tables are not ready.');

                    return self::FAILURE;
                }
            }

            $now = now('UTC');
            $pending = DB::table('analytics_order_attributions as a')
                ->join('analytics_sessions as s', 's.id', '=', 'a.session_id')
                ->join('analytics_visitors as v', 'v.id', '=', 's.visitor_id')
                ->whereNull('a.purchase_recorded_at')
                ->whereNull('v.revoked_at')
                ->where('a.created_at', '>', $now->copy()->subDays($retentionDays)->format('Y-m-d H:i:s.v'))
                ->where('a.consent_expires_at', '>', $now->format('Y-m-d H:i:s.v'))
                ->where('v.identity_expires_at', '>', $now->format('Y-m-d H:i:s.v'))
                ->count();
            $this->line("Pending attributions within retention and consent windows: {$pending}");
            $this->line('Geolocation provider: '.(string) AnalyticsSettings::geolocationProvider());
            $this->line('Visitors: '.DB::table('analytics_visitors')->count());
            $this->line('Sessions: '.DB::table('analytics_sessions')->count());
            $this->line('Events: '.DB::table('analytics_events')->count());
            $this->line('Sessions with country: '.DB::table('analytics_sessions')->whereNotNull('country_code')->count());
            $this->line('Attributed orders: '.DB::table('analytics_order_attributions')->count());
            $this->line('Purchases recorded: '.DB::table('analytics_events')->where('event_name', 'purchase')->count());
            $this->line('Daily sessions: '.DB::table('analytics_daily_sessions')->count());
            $this->line('Daily events: '.DB::table('analytics_daily_events')->count());
            $this->line('Daily history: '.((string) (DB::table('analytics_daily_sessions')->min('date') ?? 'none')).' to '.((string) (DB::table('analytics_daily_sessions')->max('date') ?? 'none')));
            $lastEvent = DB::table('analytics_events')->max('received_at');
            $this->line('Last event received at: '.($lastEvent ?? 'none'));
            $distribution = DB::table('analytics_events')->selectRaw('event_name, COUNT(*) as aggregate')
                ->groupBy('event_name')->orderBy('event_name')->pluck('aggregate', 'event_name');
            $this->line('Events by type: '.($distribution->isEmpty() ? 'none' : $distribution->map(
                fn ($count, string $name): string => $name.'='.(int) $count,
            )->implode(', ')));

            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Analytics diagnostics could not read the database or database cache.');

            return self::FAILURE;
        }
    }
}

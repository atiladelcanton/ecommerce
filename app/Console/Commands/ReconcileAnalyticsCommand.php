<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Analytics\RecordOrderAnalytics;
use App\Console\AnalyticsMaintenance;
use App\Support\Analytics\AnalyticsSettings;
use Illuminate\Console\Command;

final class ReconcileAnalyticsCommand extends Command
{
    protected $signature = 'analytics:reconcile';

    protected $description = 'Reconcile pending analytics purchase events';

    public function handle(AnalyticsMaintenance $maintenance): int
    {
        if (! AnalyticsSettings::enabled()) {
            $this->info('Analytics is disabled; reconciliation skipped.');

            return self::SUCCESS;
        }

        return $maintenance->run($this, AnalyticsMaintenance::RECONCILE, fn (): array => [
            'purchases_recorded' => app(RecordOrderAnalytics::class)->reconcile(),
        ]);
    }
}

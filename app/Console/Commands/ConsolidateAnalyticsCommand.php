<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Analytics\ConsolidateAnalyticsAction;
use App\Console\AnalyticsMaintenance;
use Illuminate\Console\Command;

final class ConsolidateAnalyticsCommand extends Command
{
    protected $signature = 'analytics:consolidate {--full : Rebuild every retained day instead of the incremental window}';

    protected $description = 'Consolidate analytics sessions and events into daily reporting facts';

    public function handle(AnalyticsMaintenance $maintenance): int
    {
        return $maintenance->run($this, AnalyticsMaintenance::CONSOLIDATE, fn (): array => app(ConsolidateAnalyticsAction::class)
            ->execute((bool) $this->option('full')));
    }
}

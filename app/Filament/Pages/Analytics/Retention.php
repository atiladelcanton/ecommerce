<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Retention extends BaseAnalyticsPage
{
    protected static ?string $title = 'Retenção';

    protected static ?string $navigationLabel = 'Retenção';

    protected static ?string $slug = 'analytics-retencao';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-left';

    protected static ?int $navigationSort = 13;

    protected static ?string $analyticsDescription = 'Coortes, retorno D1/D7/D14/D30 e recompra.';

    protected function reportName(): string
    {
        return 'retention';
    }
}

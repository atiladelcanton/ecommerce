<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Overview extends BaseAnalyticsPage
{
    protected static ?string $title = 'Visão geral';

    protected static ?string $navigationLabel = 'Visão geral';

    protected static ?string $slug = 'analytics';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 1;

    protected static ?string $analyticsDescription = 'Resumo de audiência, engajamento e conversão da loja.';

    protected function reportName(): string
    {
        return 'overview';
    }
}

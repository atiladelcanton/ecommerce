<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Realtime extends BaseAnalyticsPage
{
    protected static ?string $title = 'Tempo real';

    protected static ?string $navigationLabel = 'Tempo real';

    protected static ?string $slug = 'analytics-tempo-real';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-signal';

    protected static ?int $navigationSort = 2;

    protected static ?string $analyticsDescription = 'Atividade dos últimos minutos, sem identificação pessoal.';

    protected function reportName(): string
    {
        return 'realtime';
    }

    protected function showFilters(): bool
    {
        return false;
    }
}

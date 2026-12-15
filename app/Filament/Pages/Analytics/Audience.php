<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Audience extends BaseAnalyticsPage
{
    protected static ?string $title = 'Público';

    protected static ?string $navigationLabel = 'Público';

    protected static ?string $slug = 'analytics-publico';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 3;

    protected static ?string $analyticsDescription = 'Novos e recorrentes, frequência e características dos visitantes.';

    protected function reportName(): string
    {
        return 'audience';
    }
}

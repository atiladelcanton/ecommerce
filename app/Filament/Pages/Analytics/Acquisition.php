<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Acquisition extends BaseAnalyticsPage
{
    protected static ?string $title = 'Aquisição';

    protected static ?string $navigationLabel = 'Aquisição';

    protected static ?string $slug = 'analytics-aquisicao';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?int $navigationSort = 4;

    protected static ?string $analyticsDescription = 'Origens, campanhas, referências e conversão por canal.';

    protected function reportName(): string
    {
        return 'acquisition';
    }
}

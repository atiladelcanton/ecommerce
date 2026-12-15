<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Searches extends BaseAnalyticsPage
{
    protected static ?string $title = 'Pesquisas';

    protected static ?string $navigationLabel = 'Pesquisas';

    protected static ?string $slug = 'analytics-pesquisas';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static ?int $navigationSort = 8;

    protected static ?string $analyticsDescription = 'Termos buscados, buscas sem resultado e oportunidades de catálogo.';

    protected function reportName(): string
    {
        return 'searches';
    }
}

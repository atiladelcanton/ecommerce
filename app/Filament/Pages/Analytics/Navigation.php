<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Navigation extends BaseAnalyticsPage
{
    protected static ?string $title = 'Navegação';

    protected static ?string $navigationLabel = 'Navegação';

    protected static ?string $slug = 'analytics-navegacao';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static ?int $navigationSort = 7;

    protected static ?string $analyticsDescription = 'Entradas, saídas, páginas mais vistas e fluxo entre páginas.';

    protected function reportName(): string
    {
        return 'navigation';
    }
}

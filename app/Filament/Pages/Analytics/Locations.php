<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Locations extends BaseAnalyticsPage
{
    protected static ?string $title = 'Localização';

    protected static ?string $navigationLabel = 'Localização';

    protected static ?string $slug = 'analytics-localizacao';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static ?int $navigationSort = 6;

    protected static ?string $analyticsDescription = 'Países, estados e cidades com cobertura geográfica declarada.';

    protected function reportName(): string
    {
        return 'locations';
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Events extends BaseAnalyticsPage
{
    protected static ?string $title = 'Eventos';

    protected static ?string $navigationLabel = 'Eventos';

    protected static ?string $slug = 'analytics-eventos';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    protected static ?int $navigationSort = 11;

    protected static ?string $analyticsDescription = 'Catálogo de eventos registrados e volume por tipo.';

    protected function reportName(): string
    {
        return 'events';
    }
}

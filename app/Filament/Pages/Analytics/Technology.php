<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Technology extends BaseAnalyticsPage
{
    protected static ?string $title = 'Tecnologia';

    protected static ?string $navigationLabel = 'Tecnologia';

    protected static ?string $slug = 'analytics-tecnologia';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?int $navigationSort = 6;

    protected static ?string $analyticsDescription = 'Dispositivos, navegadores e sistemas operacionais.';

    protected function reportName(): string
    {
        return 'technology';
    }
}

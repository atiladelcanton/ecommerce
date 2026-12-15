<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Conversion extends BaseAnalyticsPage
{
    protected static ?string $title = 'Conversão';

    protected static ?string $navigationLabel = 'Conversão';

    protected static ?string $slug = 'analytics-conversao';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-trending-up';

    protected static ?int $navigationSort = 11;

    protected static ?string $analyticsDescription = 'Funil da visita até a compra aprovada, com abandono do checkout.';

    protected function reportName(): string
    {
        return 'conversion';
    }
}

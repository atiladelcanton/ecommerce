<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

final class Products extends BaseAnalyticsPage
{
    protected static ?string $title = 'Produtos';

    protected static ?string $navigationLabel = 'Produtos';

    protected static ?string $slug = 'analytics-produtos';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?int $navigationSort = 10;

    protected static ?string $analyticsDescription = 'Visualizações, carrinho, pedidos e receita por produto.';

    protected function reportName(): string
    {
        return 'products';
    }
}
